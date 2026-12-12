<?php

declare(strict_types=1);

namespace App\Domain\Payments;

use App\Models\Booking;
use App\Models\Demand;
use App\Models\Instalment;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Receipt;
use App\Services\AuditService;
use App\Services\SequenceService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Append-only payment ledger (docs/08). Rules enforced here:
 * - amounts in integer paise, payment > 0, reversal/refund negative linked entries
 * - allocations never exceed net posted amount; no hard delete or silent edits
 * - receipt only on posted payment, immutable sequential number + frozen snapshot
 * - everything reconciled inside one transaction with locked booking/instalments
 */
class LedgerService
{
    public const METHODS = ['bank_transfer', 'cheque', 'cash', 'other'];

    /** Post a payment with allocations. Allocations null → oldest unpaid first. */
    public function postPayment(Booking $booking, array $data, string $membershipId): Payment
    {
        if (! in_array($data['method'], self::METHODS, true)) {
            throw new HttpException(422, 'Invalid payment method.');
        }
        $amount = (int) $data['amount_paise'];
        if ($amount <= 0) {
            throw new HttpException(422, 'Amount must be positive.');
        }
        if ($booking->status !== 'booked' && $booking->status !== 'completed') {
            throw new HttpException(422, 'Payments can only be posted against active bookings.');
        }

        if ($data['idempotency_key'] ?? null) {
            $existing = Payment::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($booking, $data, $amount, $membershipId) {
            // lock booking row — reconcile before commit
            Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            $payment = new Payment([
                'booking_id' => $booking->id,
                'kind' => 'payment',
                'amount_paise' => $amount,
                'method' => $data['method'],
                'payment_date' => $data['payment_date'],
                'reference' => $data['reference'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'posted_by_membership_id' => $membershipId,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);
            $payment->tenant_id = $booking->tenant_id;
            $payment->save();

            // allocations: explicit or oldest unpaid default
            $allocations = $data['allocations'] ?? $this->defaultAllocations($booking, $amount);
            $this->validateAndWriteAllocations($payment, $allocations);

            // duplicate reference warning (not blocking for cash)
            if ($payment->reference && $payment->method !== 'cash') {
                $dupe = Payment::where('booking_id', $booking->id)
                    ->where('reference', $payment->reference)
                    ->where('method', $payment->method)
                    ->where('id', '!=', $payment->id)
                    ->exists();
                if ($dupe) {
                    $payment->forceFill(['remarks' => trim(($payment->remarks ?? '').' [duplicate reference — review]')])->save();
                }
            }

            // receipt: immutable number + frozen snapshot
            $this->issueReceipt($payment, $membershipId);

            app(AuditService::class)->record('payment.post', 'payment', $payment->id, [
                'booking' => $booking->booking_number, 'amount_paise' => $amount,
            ]);

            return $payment->refresh();
        });
    }

    /** Oldest unpaid instalments first; remainder becomes unallocated credit. */
    public function defaultAllocations(Booking $booking, int $amountPaise): array
    {
        $allocations = [];
        $remaining = $amountPaise;
        $instalments = Instalment::where('booking_id', $booking->id)->orderBy('sort_order')->get();

        foreach ($instalments as $instalment) {
            if ($remaining <= 0) {
                break;
            }
            $paid = (int) PaymentAllocation::where('instalment_id', $instalment->id)->sum('amount_paise');
            $outstanding = (int) $instalment->amount_paise - $paid;
            if ($outstanding <= 0) {
                continue;
            }
            $alloc = min($outstanding, $remaining);
            $allocations[] = ['instalment_id' => $instalment->id, 'amount_paise' => $alloc];
            $remaining -= $alloc;
        }
        if ($remaining > 0) {
            $allocations[] = ['instalment_id' => null, 'amount_paise' => $remaining]; // credit
        }

        return $allocations;
    }

    private function validateAndWriteAllocations(Payment $payment, array $allocations): void
    {
        $total = 0;
        foreach ($allocations as $row) {
            $amount = (int) $row['amount_paise'];
            if ($amount <= 0) {
                throw new HttpException(422, 'Allocation amounts must be positive.');
            }
            $total += $amount;
        }
        if ($total !== (int) $payment->amount_paise) {
            throw new HttpException(422, 'Allocations must equal the payment amount exactly.');
        }
        foreach ($allocations as $row) {
            if ($row['instalment_id']) {
                $instalment = Instalment::where('id', $row['instalment_id'])->where('booking_id', $payment->booking_id)->first();
                if (! $instalment) {
                    throw new HttpException(422, 'Instalment does not belong to this booking.');
                }
            }
            $allocation = new PaymentAllocation([
                'payment_id' => $payment->id,
                'instalment_id' => $row['instalment_id'] ?? null,
                'amount_paise' => (int) $row['amount_paise'],
            ]);
            $allocation->tenant_id = $payment->tenant_id;
            $allocation->save();
        }
    }

    /** Receipt issuance inside the payment transaction — immutable sequence + snapshot. */
    private function issueReceipt(Payment $payment, string $membershipId): Receipt
    {
        $booking = $payment->booking()->with(['customer.contact', 'unit', 'project'])->first();
        $number = app(SequenceService::class)->next('receipt', 'RC-');

        $receipt = new Receipt([
            'payment_id' => $payment->id,
            'receipt_number' => $number,
            'snapshot' => [
                'receipt_number' => $number,
                'payment_id' => $payment->id,
                'booking_number' => $booking->booking_number,
                'customer_name' => $booking->customer->contact->name,
                'unit_number' => $booking->unit->unit_number,
                'project_name' => $booking->project->name,
                'amount_paise' => (int) $payment->amount_paise,
                'amount_words' => \App\Support\Money::words((int) $payment->amount_paise),
                'method' => $payment->method,
                'reference' => $payment->reference,
                'payment_date' => $payment->payment_date->toDateString(),
                'allocations' => $payment->allocations()->with([])->get()->map(fn ($a) => [
                    'instalment_id' => $a->instalment_id, 'amount_paise' => (int) $a->amount_paise,
                ])->all(),
                'issued_at' => now()->toIso8601String(),
                'demo' => (bool) $booking->tenant?->is_demo,
            ],
            'issued_by_membership_id' => $membershipId,
        ]);
        $receipt->tenant_id = $payment->tenant_id;
        $receipt->save();

        return $receipt;
    }

    /** Request reversal — needs approval; original receipt preserved. */
    public function requestReversal(Payment $payment, string $reason, string $membershipId): void
    {
        if ($payment->kind !== 'payment' || $payment->status !== 'posted') {
            throw new HttpException(422, 'Only posted payments can be reversed.');
        }
        if (! trim($reason)) {
            throw new HttpException(422, 'Reversal reason required.');
        }
        $payment->forceFill([
            'reversal_status' => 'pending',
            'reversal_reason' => trim($reason),
            'reversal_requested_by' => $membershipId,
        ])->save();
    }

    /**
     * Approved reversal creates a negative compensating entry with mirrored
     * negative allocations. Nothing deleted; original receipt preserved.
     */
    public function approveReversal(Payment $payment, string $membershipId): Payment
    {
        if ($payment->reversal_status !== 'pending') {
            throw new HttpException(422, 'No pending reversal on this payment.');
        }
        if ($payment->reversal_requested_by === $membershipId) {
            throw new HttpException(422, 'Self-approval of reversal is not permitted.');
        }

        return DB::transaction(function () use ($payment, $membershipId) {
            Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            $reversal = new Payment([
                'booking_id' => $payment->booking_id,
                'kind' => 'reversal',
                'amount_paise' => -1 * (int) $payment->amount_paise,
                'method' => $payment->method,
                'payment_date' => now()->toDateString(),
                'reference' => $payment->reference,
                'remarks' => 'Reversal of '.$payment->receipt?->receipt_number.': '.$payment->reversal_reason,
                'reversal_of_id' => $payment->id,
                'posted_by_membership_id' => $membershipId,
            ]);
            $reversal->tenant_id = $payment->tenant_id;
            $reversal->save();

            foreach ($payment->allocations as $allocation) {
                $mirror = new PaymentAllocation([
                    'payment_id' => $reversal->id,
                    'instalment_id' => $allocation->instalment_id,
                    'amount_paise' => -1 * (int) $allocation->amount_paise,
                ]);
                $mirror->tenant_id = $payment->tenant_id;
                $mirror->save();
            }

            $payment->forceFill([
                'status' => 'reversed',
                'reversal_status' => 'approved',
                'reversal_approved_by' => $membershipId,
            ])->save();

            app(AuditService::class)->record('payment.reverse', 'payment', $payment->id, ['reversal_id' => $reversal->id]);

            return $reversal;
        });
    }

    public function issueDemand(Booking $booking, ?string $instalmentId, int $amountPaise, string $dueDate, string $membershipId, ?string $note = null): Demand
    {
        if ($amountPaise <= 0) {
            throw new HttpException(422, 'Demand amount must be positive.');
        }
        $demand = new Demand([
            'booking_id' => $booking->id,
            'instalment_id' => $instalmentId,
            'demand_number' => app(SequenceService::class)->next('demand', 'DM-'),
            'amount_paise' => $amountPaise,
            'due_date' => $dueDate,
            'issued_by_membership_id' => $membershipId,
            'note' => $note,
        ]);
        $demand->tenant_id = $booking->tenant_id;
        $demand->save();
        app(AuditService::class)->record('demand.issue', 'demand', $demand->id, ['booking' => $booking->booking_number]);

        return $demand;
    }

    /** Financial position for a booking — all integer paise, from ledger only. */
    public function position(Booking $booking): array
    {
        // Every posted leg counts: original payments (even when later reversed) plus their
        // negative compensating reversal/refund entries — net effect of a reversal is zero.
        $net = (int) Payment::where('booking_id', $booking->id)->sum('amount_paise');

        $instalments = Instalment::where('booking_id', $booking->id)->orderBy('sort_order')->get()->map(function ($inst) {
            $allocated = (int) PaymentAllocation::where('instalment_id', $inst->id)->sum('amount_paise');

            return [
                'id' => $inst->id,
                'label' => $inst->label,
                'amount_paise' => (int) $inst->amount_paise,
                'allocated_paise' => $allocated,
                'outstanding_paise' => (int) $inst->amount_paise - $allocated,
                'due_date' => $inst->due_date?->toDateString(),
                'is_due' => $inst->due_date && ! $inst->due_date->isFuture(),
                'is_overdue' => $inst->due_date && $inst->due_date->isPast() && (int) $inst->amount_paise - $allocated > 0,
            ];
        })->all();

        $dueOutstanding = 0;
        foreach ($instalments as $row) {
            if ($row['is_due'] && $row['outstanding_paise'] > 0) {
                $dueOutstanding += $row['outstanding_paise'];
            }
        }

        $credit = (int) PaymentAllocation::whereNull('instalment_id')
            ->whereIn('payment_id', Payment::where('booking_id', $booking->id)->pluck('id'))
            ->sum('amount_paise');

        return [
            'agreed_paise' => (int) $booking->agreed_amount_paise,
            'net_received_paise' => $net,
            'contract_balance_paise' => (int) $booking->agreed_amount_paise - $net,
            'due_outstanding_paise' => $dueOutstanding,
            'unallocated_credit_paise' => $credit,
            'instalments' => $instalments,
        ];
    }
}
