<?php

declare(strict_types=1);

namespace App\Domain\Leads;

use App\Models\FollowUp;
use App\Models\FollowUpReschedule;
use App\Models\Lead;
use App\Support\TenantContext;
use Carbon\CarbonInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FollowUpService
{
    public const TYPES = ['call', 'whatsapp', 'email', 'meeting', 'other'];
    public const OUTCOMES = ['contacted', 'not_reached', 'interested', 'not_interested', 'callback', 'other'];

    public function create(?string $leadId, ?string $customerId, string $type, CarbonInterface $dueAt, string $assigneeMembershipId, ?string $note = null): FollowUp
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new HttpException(422, 'Invalid follow-up type.');
        }
        $followUp = new FollowUp([
            'lead_id' => $leadId,
            'customer_id' => $customerId,
            'assignee_membership_id' => $assigneeMembershipId,
            'type' => $type,
            'due_at' => $dueAt,
            'note' => $note,
        ]);
        $followUp->tenant_id = app(TenantContext::class)->requireTenantId();
        $followUp->save();
        $followUp->refresh();
        $this->syncLeadNextFollowUp($leadId);
        if ($leadId) {
            LeadActivityService::record($leadId, 'followup_created', ['type' => $type, 'due_at' => $dueAt->toIso8601String()]);
        }

        return $followUp;
    }

    public function complete(FollowUp $followUp, string $outcome, ?string $remarks, ?array $nextFollowUp = null): void
    {
        if (! in_array($outcome, self::OUTCOMES, true)) {
            throw new HttpException(422, 'Invalid outcome.');
        }
        if ($followUp->status !== 'pending') {
            throw new HttpException(422, 'Only pending follow-ups can be completed.');
        }
        $followUp->forceFill([
            'status' => 'completed',
            'outcome' => $outcome,
            'remarks' => $remarks,
            'completed_at' => now(),
        ])->save();

        if ($followUp->lead_id) {
            LeadActivityService::record($followUp->lead_id, 'followup_completed', ['outcome' => $outcome, 'type' => $followUp->type]);
        }
        if ($nextFollowUp) {
            $this->create($followUp->lead_id, $followUp->customer_id, $nextFollowUp['type'], \Carbon\Carbon::parse($nextFollowUp['due_at']), $followUp->assignee_membership_id, $nextFollowUp['note'] ?? null);
        }
        $this->syncLeadNextFollowUp($followUp->lead_id);
    }

    public function reschedule(FollowUp $followUp, CarbonInterface $newDueAt): void
    {
        if ($followUp->status !== 'pending') {
            throw new HttpException(422, 'Only pending follow-ups can be rescheduled.');
        }
        $log = new FollowUpReschedule([
            'follow_up_id' => $followUp->id,
            'old_due_at' => $followUp->due_at,
            'new_due_at' => $newDueAt,
            'actor_membership_id' => app(TenantContext::class)->membership()?->id,
        ]);
        $log->tenant_id = $followUp->tenant_id;
        $log->save();
        $followUp->forceFill(['due_at' => $newDueAt, 'reschedule_count' => $followUp->reschedule_count + 1])->save();
        $this->syncLeadNextFollowUp($followUp->lead_id);
    }

    public function cancel(FollowUp $followUp): void
    {
        if ($followUp->status !== 'pending') {
            throw new HttpException(422, 'Only pending follow-ups can be cancelled.');
        }
        $followUp->forceFill(['status' => 'cancelled'])->save();
        $this->syncLeadNextFollowUp($followUp->lead_id);
    }

    /** Lead next follow-up = earliest open task. */
    private function syncLeadNextFollowUp(?string $leadId): void
    {
        if (! $leadId) {
            return;
        }
        $next = FollowUp::where('lead_id', $leadId)->where('status', 'pending')->orderBy('due_at')->value('due_at');
        Lead::where('id', $leadId)->update(['next_followup_at' => $next]);
    }
}
