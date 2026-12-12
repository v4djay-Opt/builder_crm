<?php

declare(strict_types=1);

namespace App\Domain\Bookings;

use App\Domain\Inventory\InventoryService;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Customer;
use App\Models\Instalment;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Models\Unit;
use App\Services\AuditService;
use App\Services\SequenceService;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Booking lifecycle (docs/08): draft → pending_approval → booked → completed,
 * or rejected / cancellation_requested → cancelled. Approval revalidates everything
 * under the unit row lock; unit transition + customer + instalments + outbox atomically.
 * Server-side calculation only — client totals never trusted.
 */
class BookingService
{
    public function __construct(
        private InventoryService $inventory,
    ) {}

    /** Create or reuse a customer from a lead/contact. */
    public function ensureCustomer(string $tenantId, string $contactId, ?string $leadId, ?string $ownerMembershipId): Customer
    {
        $existing = Customer::where('contact_id', $contactId)->first();
        if ($existing) {
            return $existing;
        }
        $customer = new Customer([
            'contact_id' => $contactId,
            'lead_id' => $leadId,
            'owner_membership_id' => $ownerMembershipId,
        ]);
        $customer->tenant_id = $tenantId;
        $customer->save();

        return $customer;
    }

    /**
     * Server-side quote: unit current price minus validated discount.
     * Discount thresholds enforced at approval, not here.
     */
    public function quote(Unit $unit, int $discountPaise = 0): array
    {
        $price = $unit->currentPrice;
        if (! $price) {
            throw new HttpException(422, 'Unit has no active price version.');
        }
        $base = $price->totalPaise();
        if ($discountPaise < 0 || $discountPaise > $base) {
            throw new HttpException(422, 'Invalid discount.');
        }
        $agreed = $base - $discountPaise;

        return [
            'base_price_paise' => $base,
            'discount_paise' => $discountPaise,
            'agreed_amount_paise' => $agreed,
            'snapshot' => [
                'unit_id' => $unit->id,
                'unit_number' => $unit->unit_number,
                'base_price_paise' => $base,
                'rate_per_area' => $price->rate_per_area,
                'super_area' => $unit->super_area,
                'discount_paise' => $discountPaise,
                'agreed_amount_paise' => $agreed,
                'price_version_id' => $price->id,
                'price_effective_at' => $price->effective_at?->toIso8601String(),
                'quoted_at' => now()->toIso8601String(),
            ],
            'price_version_id' => $price->id,
        ];
    }

    /** Compute instalment schedule from a template snapshot. Rounding remainder to last instalment. */
    public function buildSchedule(array $templateItems, int $agreedPaise, CarbonImmutable $bookingDate): array
    {
        $rows = [];
        $allocated = 0;
        $count = count($templateItems);
        foreach (array_values($templateItems) as $i => $item) {
            if ($item['kind'] === 'percent') {
                $amount = (int) round($agreedPaise * ($item['value'] / 10000));
            } else {
                $amount = (int) $item['value'];
            }
            // last instalment absorbs rounding remainder
            if ($i === $count - 1) {
                $amount = $agreedPaise - $allocated;
            }
            $allocated += $amount;

            $dueDate = match ($item['due_rule']) {
                'on_booking' => $bookingDate->toDateString(),
                'days_after_booking' => $bookingDate->addDays((int) ($item['due_days'] ?? 0))->toDateString(),
                'fixed_date' => $bookingDate->toDateString(), // fixed dates set on template items at config time; fallback booking date
                default => null, // construction_milestone: due when milestone completes
            };

            $rows[] = [
                'label' => $item['label'],
                'amount_paise' => $amount,
                'due_date' => $dueDate,
                'due_rule' => $item['due_rule'],
                'milestone_key' => $item['milestone_key'] ?? null,
                'sort_order' => $item['sort_order'],
            ];
        }

        if (array_sum(array_column($rows, 'amount_paise')) !== $agreedPaise) {
            throw new \LogicException('Schedule does not sum to agreed amount — bug.');
        }

        return $rows;
    }

    /** Step 1: create draft booking. */
    public function createDraft(array $data, string $membershipId): Booking
    {
        $tenantId = app(TenantContext::class)->requireTenantId();

        if ($data['idempotency_key'] ?? null) {
            $existing = Booking::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing;
            }
        }

        $unit = Unit::findOrFail($data['unit_id']);
        $quote = $this->quote($unit, (int) ($data['discount_paise'] ?? 0));

        $lead = isset($data['lead_id']) ? Lead::find($data['lead_id']) : null;
        $customer = isset($data['customer_id'])
            ? Customer::findOrFail($data['customer_id'])
            : $this->ensureCustomer($tenantId, $lead?->contact_id ?? $data['contact_id'], $lead?->id, $membershipId);

        $booking = new Booking([
            'customer_id' => $customer->id,
            'unit_id' => $unit->id,
            'project_id' => $unit->project_id,
            'lead_id' => $lead?->id,
            'status' => 'draft',
            'agreed_amount_paise' => $quote['agreed_amount_paise'],
            'base_price_paise' => $quote['base_price_paise'],
            'discount_paise' => $quote['discount_paise'],
            'discount_reason' => $data['discount_reason'] ?? null,
            'price_snapshot' => $quote['snapshot'],
            'price_version_id' => $quote['price_version_id'],
            'plan_template_id' => $data['plan_template_id'] ?? null,
            'idempotency_key' => $data['idempotency_key'] ?? null,
            'created_by_membership_id' => $membershipId,
        ]);
        $booking->tenant_id = $tenantId;
        $booking->save();

        $this->log($booking, 'submitted', $membershipId, 'draft created');
        app(AuditService::class)->record('booking.create', 'booking', $booking->id, ['unit' => $unit->unit_number]);

        return $booking;
    }

    /** Step 2: submit for approval. */
    public function submitForApproval(Booking $booking, string $membershipId): void
    {
        if ($booking->status !== 'draft') {
            throw new HttpException(422, "Booking is {$booking->status}; only drafts can be submitted.");
        }
        $booking->forceFill(['status' => 'pending_approval', 'version' => $booking->version + 1])->save();
        $this->log($booking, 'submitted', $membershipId);
    }

    /**
     * Step 3: approve. Everything under unit lock + transaction:
     * revalidate availability/hold ownership, price version consistency, self-approval ban,
     * then booking number + unit occupancy + instalments + lead won atomically.
     */
    public function approve(Booking $booking, string $membershipId, ?string $holdId = null): Booking
    {
        if ($booking->status !== 'pending_approval') {
            throw new ConflictHttpException("Booking is {$booking->status}; cannot approve.");
        }
        if ($booking->created_by_membership_id === $membershipId) {
            throw new HttpException(422, 'Self-approval is not permitted — a different approver is required.');
        }

        // Discount threshold: >5% requires Sales Head or Super Admin per config (checked by caller permission hook).
        return DB::transaction(function () use ($booking, $membershipId, $holdId) {
            $booking->refresh();

            $this->inventory->withUnitLock($booking->unit_id, function (Unit $unit) use ($booking, $membershipId, $holdId) {
                // Revalidate price snapshot consistency — if price changed since draft, approval needs re-quote.
                $currentPrice = $unit->currentPrice;
                if ($currentPrice && $currentPrice->id !== $booking->price_version_id) {
                    throw new ConflictHttpException('Unit price changed since this booking was drafted. Re-quote required.');
                }

                $this->inventory->occupyForBooking($unit, $booking->id, $holdId);

                $number = app(SequenceService::class)->next('booking', 'BK-');
                $booking->forceFill([
                    'status' => 'booked',
                    'booking_number' => $number,
                    'approved_by_membership_id' => $membershipId,
                    'approved_at' => now(),
                    'version' => $booking->version + 1,
                ])->save();

                // instalments from frozen plan snapshot
                $items = $booking->plan_snapshot['items'] ?? [];
                if ($items) {
                    foreach ($this->buildSchedule($items, (int) $booking->agreed_amount_paise, CarbonImmutable::now()) as $row) {
                        $instalment = new Instalment($row + ['booking_id' => $booking->id]);
                        $instalment->tenant_id = $booking->tenant_id;
                        $instalment->save();
                    }
                }

                // lead won — only via approved booking, never drag-drop
                if ($booking->lead_id) {
                    $lead = Lead::find($booking->lead_id);
                    $wonStage = PipelineStage::where('system_key', 'won')->first();
                    if ($lead && $wonStage) {
                        $lead->forceFill(['stage_id' => $wonStage->id, 'status' => 'won', 'won_booking_id' => $booking->id, 'version' => $lead->version + 1])->save();
                        \App\Domain\Leads\LeadActivityService::record($lead->id, 'booking', ['booking_id' => $booking->id, 'number' => $number]);
                    }
                }
            }, $booking->tenant_id);

            $this->log($booking, 'approved', $membershipId);
            app(AuditService::class)->record('booking.approve', 'booking', $booking->id, ['number' => $booking->booking_number]);

            return $booking->refresh();
        });
    }

    public function reject(Booking $booking, string $membershipId, string $reason): void
    {
        if ($booking->status !== 'pending_approval') {
            throw new ConflictHttpException("Booking is {$booking->status}; cannot reject.");
        }
        if (! trim($reason)) {
            throw new HttpException(422, 'Rejection reason required.');
        }
        $booking->forceFill(['status' => 'rejected', 'rejected_at' => now(), 'rejection_reason' => trim($reason), 'version' => $booking->version + 1])->save();
        $this->log($booking, 'rejected', $membershipId, $reason);
        app(AuditService::class)->record('booking.reject', 'booking', $booking->id);
    }

    public function requestCancellation(Booking $booking, string $membershipId, string $reason): void
    {
        if ($booking->status !== 'booked') {
            throw new ConflictHttpException("Booking is {$booking->status}; only active bookings can be cancelled.");
        }
        if (! trim($reason)) {
            throw new HttpException(422, 'Cancellation reason required.');
        }
        $booking->forceFill([
            'status' => 'cancellation_requested',
            'cancellation_reason' => trim($reason),
            'cancellation_requested_by' => $membershipId,
            'cancellation_requested_at' => now(),
            'version' => $booking->version + 1,
        ])->save();
        $this->log($booking, 'cancellation_requested', $membershipId, $reason);
    }

    /**
     * Approve cancellation: unit released only here, never on request.
     * Original booking preserved — never deleted.
     */
    public function approveCancellation(Booking $booking, string $membershipId): void
    {
        if ($booking->status !== 'cancellation_requested') {
            throw new ConflictHttpException("Booking is {$booking->status}; no pending cancellation.");
        }
        if ($booking->cancellation_requested_by === $membershipId) {
            throw new HttpException(422, 'Self-approval of cancellation is not permitted.');
        }

        DB::transaction(function () use ($booking, $membershipId) {
            $booking->forceFill([
                'status' => 'cancelled',
                'cancellation_approved_by' => $membershipId,
                'cancelled_at' => now(),
                'version' => $booking->version + 1,
            ])->save();

            $this->inventory->withUnitLock($booking->unit_id, function (Unit $unit) use ($booking) {
                if ($unit->status === 'booked') {
                    $this->inventory->releaseBookingOccupancy($unit, 'cancellation approved: '.$booking->booking_number);
                }
            }, $booking->tenant_id);

            // reopen linked lead with reason
            if ($booking->lead_id) {
                $lead = Lead::find($booking->lead_id);
                if ($lead && $lead->status === 'won') {
                    $newStage = PipelineStage::where('system_key', 'negotiation')->first();
                    $lead->forceFill(['stage_id' => $newStage?->id, 'status' => 'open', 'won_booking_id' => null, 'version' => $lead->version + 1])->save();
                    \App\Domain\Leads\LeadActivityService::record($lead->id, 'reopened', ['reason' => 'booking cancelled: '.$booking->booking_number]);
                }
            }

            $this->log($booking, 'cancellation_approved', $membershipId);
            app(AuditService::class)->record('booking.cancel', 'booking', $booking->id);
        });
    }

    private function log(Booking $booking, string $action, string $membershipId, ?string $note = null): void
    {
        $entry = new BookingApproval([
            'booking_id' => $booking->id,
            'action' => $action,
            'actor_membership_id' => $membershipId,
            'note' => $note,
        ]);
        $entry->tenant_id = $booking->tenant_id;
        $entry->save();
    }
}
