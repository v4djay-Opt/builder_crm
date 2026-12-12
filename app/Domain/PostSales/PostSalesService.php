<?php

declare(strict_types=1);

namespace App\Domain\PostSales;

use App\Domain\Payments\LedgerService;
use App\Models\AgreementTracker;
use App\Models\Booking;
use App\Models\ConstructionMilestone;
use App\Models\Instalment;
use App\Models\PossessionChecklist;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestActivity;
use App\Support\TenantContext;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Post-sales workflows (docs/09): service requests, milestones, agreements, possession. */
class PostSalesService
{
    // ---- service requests ----
    public function createRequest(array $data, string $membershipId): ServiceRequest
    {
        $request = new ServiceRequest([
            'customer_id' => $data['customer_id'] ?? null,
            'booking_id' => $data['booking_id'] ?? null,
            'type' => $data['type'],
            'subject' => trim($data['subject']),
            'description' => $data['description'] ?? null,
            'assignee_membership_id' => $data['assignee_membership_id'] ?? null,
            'priority' => $data['priority'] ?? 'medium',
            'sla_due_at' => isset($data['sla_hours']) ? now()->addHours((int) $data['sla_hours']) : null,
        ]);
        $request->tenant_id = app(TenantContext::class)->requireTenantId();
        $request->save();
        $request->refresh();
        $this->logActivity($request, 'created', null, $membershipId);

        return $request;
    }

    public function transitionRequest(ServiceRequest $request, string $toStatus, string $membershipId, ?string $note = null): void
    {
        $allowed = [
            'open' => ['in_progress', 'closed'],
            'in_progress' => ['resolved', 'closed'],
            'resolved' => ['closed', 'reopened'],
            'closed' => ['reopened'],
            'reopened' => ['in_progress', 'closed'],
        ];
        if (! in_array($toStatus, $allowed[$request->status] ?? [], true)) {
            throw new HttpException(422, "Cannot move from {$request->status} to {$toStatus}.");
        }
        $request->forceFill(['status' => $toStatus, 'version' => $request->version + 1])->save();
        $this->logActivity($request, 'status:'.$toStatus, $note, $membershipId);
    }

    public function logActivity(ServiceRequest $request, string $type, ?string $note, ?string $membershipId): void
    {
        $activity = new ServiceRequestActivity([
            'service_request_id' => $request->id,
            'type' => $type,
            'note' => $note,
            'actor_membership_id' => $membershipId,
        ]);
        $activity->tenant_id = $request->tenant_id;
        $activity->save();
    }

    // ---- construction milestones ----
    /** Engineer update — approval required before it triggers financial workflow. */
    public function updateMilestone(ConstructionMilestone $milestone, array $data, string $membershipId): void
    {
        $milestone->forceFill([
            'progress_percent' => max(0, min(100, (int) ($data['progress_percent'] ?? $milestone->progress_percent))),
            'actual_date' => $data['actual_date'] ?? $milestone->actual_date,
            'notes' => $data['notes'] ?? $milestone->notes,
            'status' => $data['status'] ?? $milestone->status,
            'updated_by' => $membershipId,
        ])->save();

        // delayed derived from planned date — not destructive
        if ($milestone->planned_date && $milestone->status !== 'approved' && $milestone->planned_date->isPast() && ! $milestone->actual_date) {
            $milestone->forceFill(['status' => 'delayed'])->save();
        }
    }

    /**
     * Approval: completes the milestone and triggers due-dates on linked
     * construction-milestone instalments across bookings of the project+tower.
     */
    public function approveMilestone(ConstructionMilestone $milestone, string $membershipId): int
    {
        $milestone->forceFill([
            'status' => 'approved',
            'actual_date' => $milestone->actual_date ?? now()->toDateString(),
            'progress_percent' => 100,
            'approved_by' => $membershipId,
            'approved_at' => now(),
        ])->save();

        // release due dates on pending milestone instalments
        $count = 0;
        $bookings = Booking::where('project_id', $milestone->project_id)
            ->whereIn('status', ['booked', 'completed'])
            ->when($milestone->tower_id, fn ($q) => $q->whereHas('unit', fn ($u) => $u->where('tower_id', $milestone->tower_id)))
            ->pluck('id');
        foreach ($bookings as $bookingId) {
            $count += Instalment::where('booking_id', $bookingId)
                ->where('due_rule', 'construction_milestone')
                ->where('milestone_key', $milestone->milestone_key)
                ->whereNull('due_date')
                ->update(['due_date' => $milestone->actual_date ?? now()->toDateString(), 'updated_at' => now()]);
        }
        \App\Services\AuditService::class;
        app(\App\Services\AuditService::class)->record('construction.milestone.approve', 'construction_milestone', $milestone->id, ['instalments_released' => $count]);

        return $count;
    }

    // ---- agreements ----
    public function transitionAgreement(AgreementTracker $tracker, string $toStatus, string $membershipId, ?string $documentId = null): void
    {
        $order = ['not_started', 'requested', 'prepared', 'signed', 'verified'];
        $currentIdx = array_search($tracker->status, $order, true);
        $targetIdx = array_search($toStatus, $order, true);
        if ($targetIdx === false || $targetIdx !== $currentIdx + 1) {
            throw new HttpException(422, 'Agreement states advance one step at a time.');
        }
        $tracker->forceFill([
            'status' => $toStatus,
            'document_id' => $documentId ?? $tracker->document_id,
            'signed_at' => $toStatus === 'signed' ? now()->toDateString() : $tracker->signed_at,
        ])->save();
    }

    // ---- possession ----
    public function checklistFor(Booking $booking): PossessionChecklist
    {
        return PossessionChecklist::firstOrCreate(
            ['tenant_id' => $booking->tenant_id, 'booking_id' => $booking->id],
            []
        );
    }

    public function syncChecklist(PossessionChecklist $checklist): void
    {
        $booking = Booking::with('customer')->findOrFail($checklist->booking_id);
        $position = app(LedgerService::class)->position($booking);

        $checklist->forceFill([
            'final_dues_cleared' => $position['due_outstanding_paise'] <= 0 && $position['contract_balance_paise'] <= 0,
            'kyc_complete' => $booking->customer->kyc_status === 'verified',
            'agreement_signed' => in_array(AgreementTracker::where('booking_id', $booking->id)->value('status'), ['signed', 'verified'], true),
        ])->save();

        $ready = $checklist->final_dues_cleared && $checklist->kyc_complete && $checklist->agreement_signed
            && $checklist->inspection_done && $checklist->documents_complete;
        if ($checklist->status === 'pending' && $ready) {
            $checklist->forceFill(['status' => 'ready'])->save();
        }
    }

    /** Handover blocked unless checklist met — or explicit exception reason (audited). */
    public function handover(PossessionChecklist $checklist, string $membershipId, ?string $note, ?string $exceptionReason = null): void
    {
        $this->syncChecklist($checklist);
        $checklist->refresh();

        if ($checklist->status === 'handed_over') {
            throw new HttpException(422, 'Already handed over.');
        }
        if ($checklist->status !== 'ready' && ! trim((string) $exceptionReason)) {
            $missing = [];
            if (! $checklist->final_dues_cleared) {
                $missing[] = 'final dues';
            }
            if (! $checklist->kyc_complete) {
                $missing[] = 'KYC';
            }
            if (! $checklist->agreement_signed) {
                $missing[] = 'signed agreement';
            }
            if (! $checklist->inspection_done) {
                $missing[] = 'inspection';
            }
            if (! $checklist->documents_complete) {
                $missing[] = 'documents';
            }
            throw new HttpException(422, 'Checklist incomplete: '.implode(', ', $missing).'. Provide an exception reason for override.');
        }

        $checklist->forceFill([
            'status' => 'handed_over',
            'handover_date' => now()->toDateString(),
            'handover_by' => $membershipId,
            'handover_note' => $note,
            'exception_reason' => $exceptionReason,
        ])->save();

        // unit closes to sold — possession is the closing event
        $booking = Booking::findOrFail($checklist->booking_id);
        if ($booking->status === 'booked') {
            $booking->forceFill(['status' => 'completed'])->save();
            app(\App\Domain\Inventory\InventoryService::class)->withUnitLock($booking->unit_id, function ($unit) {
                if ($unit->status === 'booked') {
                    app(\App\Domain\Inventory\InventoryService::class)->markSold($unit, 'possession handed over');
                }
            }, $booking->tenant_id);
        }
        app(\App\Services\AuditService::class)->record('possession.handover', 'booking', $booking->id, ['exception' => $exceptionReason]);
    }
}
