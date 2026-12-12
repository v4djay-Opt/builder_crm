<?php

declare(strict_types=1);

namespace App\Domain\Partners;

use App\Domain\Leads\PhoneNumber;
use App\Models\Booking;
use App\Models\Lead;
use App\Models\Partner;
use App\Models\PartnerCommission;
use App\Models\PartnerPayout;
use App\Models\PartnerRegistration;
use App\Services\AuditService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Partner attribution + commissions (docs/09).
 * First valid registration within window wins; conflicts go to review —
 * never disclose existing owner data to partners. Commission from snapshot rate,
 * exact paise. Cancellation → adjustment entry, never delete.
 */
class PartnerService
{
    public function register(Partner $partner, array $data): PartnerRegistration
    {
        if ($partner->status !== 'active') {
            throw new HttpException(422, 'Partner is not active.');
        }
        $phone = PhoneNumber::normalize($data['customer_phone'] ?? '');
        if (! $phone) {
            throw new HttpException(422, 'A valid customer phone is required.');
        }
        if (! ($data['consent_confirmed'] ?? false)) {
            throw new HttpException(422, 'Customer consent confirmation is required.');
        }
        if (! trim((string) ($data['customer_name'] ?? ''))) {
            throw new HttpException(422, 'Customer name is required.');
        }
        if (($data['project_id'] ?? null) && $partner->project_ids && ! in_array($data['project_id'], $partner->project_ids, true)) {
            throw new HttpException(422, 'Partner is not permitted for this project.');
        }

        $registration = new PartnerRegistration([
            'partner_id' => $partner->id,
            'project_id' => $data['project_id'] ?? null,
            'customer_name' => trim($data['customer_name']),
            'customer_phone_e164' => $phone,
            'consent_confirmed' => true,
            'note' => $data['note'] ?? null,
            'expires_at' => now()->addDays($partner->attribution_window_days ?: 30),
        ]);
        $registration->tenant_id = $partner->tenant_id;
        $registration->save();
        $registration->refresh();

        // duplicate check: open registration from ANY partner for same phone+project within window
        $conflict = PartnerRegistration::where('customer_phone_e164', $phone)
            ->where('id', '!=', $registration->id)
            ->whereIn('status', ['pending', 'accepted'])
            ->where('expires_at', '>', now())
            ->when($registration->project_id, fn ($q) => $q->where('project_id', $registration->project_id))
            ->first();

        if ($conflict) {
            if ($conflict->partner_id === $partner->id) {
                $registration->forceFill(['status' => 'rejected', 'rejection_reason' => 'Already registered by you'])->save();
            } else {
                $registration->forceFill(['status' => 'conflict_review'])->save();
            }

            return $registration;
        }

        // try linking to existing open lead by phone (no owner disclosure)
        $lead = Lead::whereHas('contact', fn ($q) => $q->where('phone_e164', $phone))
            ->whereIn('status', ['open', 'unassigned', 'review'])
            ->when($registration->project_id, fn ($q) => $q->where('project_id', $registration->project_id))
            ->first();
        if ($lead) {
            $registration->forceFill(['lead_id' => $lead->id, 'status' => 'accepted'])->save();
        }

        return $registration;
    }

    public function reviewConflict(PartnerRegistration $registration, bool $accept, string $membershipId, ?string $reason = null): void
    {
        if ($registration->status !== 'conflict_review' && $registration->status !== 'pending') {
            throw new HttpException(422, 'Nothing to review.');
        }
        $registration->forceFill([
            'status' => $accept ? 'accepted' : 'rejected',
            'rejection_reason' => $accept ? null : ($reason ?: 'attribution conflict'),
            'reviewed_by' => $membershipId,
            'reviewed_at' => now(),
        ])->save();
        app(AuditService::class)->record('partner.registration.review', 'partner_registration', $registration->id, ['accept' => $accept]);
    }

    /** Compute commission on an approved booking attributed to a registration. Exact paise. */
    public function computeCommission(PartnerRegistration $registration, Booking $booking): PartnerCommission
    {
        if ($registration->status !== 'accepted') {
            throw new HttpException(422, 'Registration is not accepted.');
        }
        $partner = $registration->partner;
        $base = $partner->commission_base === 'collected'
            ? (int) \App\Models\Payment::where('booking_id', $booking->id)->sum('amount_paise')
            : (int) $booking->agreed_amount_paise;

        $amount = $partner->commission_kind === 'percent'
            ? (int) round($base * ($partner->commission_value / 10000))
            : (int) $partner->commission_value;

        $commission = new PartnerCommission([
            'partner_id' => $partner->id,
            'booking_id' => $booking->id,
            'registration_id' => $registration->id,
            'status' => 'pending',
            'kind' => $partner->commission_kind,
            'rate_value' => $partner->commission_value,
            'base_amount_paise' => $base,
            'amount_paise' => $amount,
        ]);
        $commission->tenant_id = $partner->tenant_id;
        $commission->save();

        return $commission;
    }

    public function markEligible(PartnerCommission $commission): void
    {
        if ($commission->status !== 'pending') {
            throw new HttpException(422, "Commission is {$commission->status}.");
        }
        $commission->forceFill(['status' => 'eligible'])->save();
    }

    public function approve(PartnerCommission $commission, string $membershipId): void
    {
        if ($commission->status !== 'eligible') {
            throw new HttpException(422, 'Only eligible commissions can be approved.');
        }
        $commission->forceFill(['status' => 'approved', 'approved_by' => $membershipId, 'approved_at' => now()])->save();
        app(AuditService::class)->record('partner.commission.approve', 'partner_commission', $commission->id);
    }

    /** Post a payout — never exceeds approved outstanding. */
    public function postPayout(PartnerCommission $commission, int $amountPaise, string $reference, string $date, string $membershipId, ?string $note = null): PartnerPayout
    {
        if (! in_array($commission->status, ['approved', 'partially_paid'], true)) {
            throw new HttpException(422, 'Commission must be approved before payout.');
        }
        if (! trim($reference)) {
            throw new HttpException(422, 'Payout reference required.');
        }
        if ($amountPaise <= 0) {
            throw new HttpException(422, 'Payout amount must be positive.');
        }
        $outstanding = (int) $commission->amount_paise - (int) $commission->paid_paise;
        if ($amountPaise > $outstanding) {
            throw new HttpException(422, 'Payout exceeds outstanding commission.');
        }

        return DB::transaction(function () use ($commission, $amountPaise, $reference, $date, $membershipId, $note) {
            $payout = new PartnerPayout([
                'partner_id' => $commission->partner_id,
                'commission_id' => $commission->id,
                'amount_paise' => $amountPaise,
                'reference' => trim($reference),
                'payout_date' => $date,
                'note' => $note,
                'posted_by' => $membershipId,
            ]);
            $payout->tenant_id = $commission->tenant_id;
            $payout->save();

            $paid = (int) $commission->paid_paise + $amountPaise;
            $commission->forceFill([
                'paid_paise' => $paid,
                'status' => $paid >= (int) $commission->amount_paise ? 'paid' : 'partially_paid',
            ])->save();
            app(AuditService::class)->record('partner.payout', 'partner_commission', $commission->id, ['amount' => $amountPaise]);

            return $payout;
        });
    }

    /** Cancellation/reversal → negative adjustment entry, paid entries never deleted. */
    public function adjustForCancellation(PartnerCommission $commission, string $reason, string $membershipId): PartnerCommission
    {
        $adjustment = new PartnerCommission([
            'partner_id' => $commission->partner_id,
            'booking_id' => $commission->booking_id,
            'registration_id' => $commission->registration_id,
            'status' => 'approved', // adjustments are pre-approved by the approver of this action
            'kind' => $commission->kind,
            'rate_value' => $commission->rate_value,
            'base_amount_paise' => 0,
            'amount_paise' => -1 * (int) $commission->amount_paise,
            'adjustment_of_id' => $commission->id,
            'approved_by' => $membershipId,
            'approved_at' => now(),
        ]);
        $adjustment->tenant_id = $commission->tenant_id;
        $adjustment->save();
        $commission->forceFill(['status' => 'cancelled'])->save();
        app(AuditService::class)->record('partner.commission.adjust', 'partner_commission', $commission->id, ['reason' => $reason]);

        return $adjustment;
    }
}
