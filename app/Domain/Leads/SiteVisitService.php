<?php

declare(strict_types=1);

namespace App\Domain\Leads;

use App\Models\SiteVisit;
use App\Models\SiteVisitReschedule;
use App\Support\TenantContext;
use Carbon\CarbonInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SiteVisitService
{
    public function schedule(string $leadId, string $projectId, string $assigneeMembershipId, CarbonInterface $scheduledAt, ?string $meetingPoint = null, ?string $notes = null): SiteVisit
    {
        $visit = new SiteVisit([
            'lead_id' => $leadId,
            'project_id' => $projectId,
            'assignee_membership_id' => $assigneeMembershipId,
            'status' => 'scheduled',
            'scheduled_at' => $scheduledAt,
            'meeting_point' => $meetingPoint,
            'notes' => $notes,
        ]);
        $visit->tenant_id = app(TenantContext::class)->requireTenantId();
        $visit->save();
        LeadActivityService::record($leadId, 'visit_scheduled', ['at' => $scheduledAt->toIso8601String()]);

        return $visit;
    }

    public function reschedule(SiteVisit $visit, CarbonInterface $newAt, ?string $reason): void
    {
        if (! in_array($visit->status, ['proposed', 'scheduled'], true)) {
            throw new HttpException(422, 'Only open visits can be rescheduled.');
        }
        $log = new SiteVisitReschedule([
            'site_visit_id' => $visit->id,
            'old_scheduled_at' => $visit->scheduled_at,
            'new_scheduled_at' => $newAt,
            'reason' => $reason,
            'actor_membership_id' => app(TenantContext::class)->membership()?->id,
        ]);
        $log->tenant_id = $visit->tenant_id;
        $log->save();
        $visit->forceFill(['scheduled_at' => $newAt, 'status' => 'scheduled', 'reschedule_count' => $visit->reschedule_count + 1])->save();
    }

    /** Completion requires outcome and feedback — never inferred. */
    public function complete(SiteVisit $visit, string $outcome, string $feedback): void
    {
        if (! in_array($visit->status, ['proposed', 'scheduled'], true)) {
            throw new HttpException(422, 'Only open visits can be completed.');
        }
        if (trim($outcome) === '' || trim($feedback) === '') {
            throw new HttpException(422, 'Outcome and feedback are required to complete a visit.');
        }
        $visit->forceFill([
            'status' => 'completed',
            'outcome' => trim($outcome),
            'feedback' => trim($feedback),
            'completed_at' => now(),
        ])->save();
        LeadActivityService::record($visit->lead_id, 'visit_completed', ['outcome' => $outcome]);
        $lead = \App\Models\Lead::find($visit->lead_id);
        if ($lead) {
            app(ScoringService::class)->score($lead);
        }
    }

    public function markNoShow(SiteVisit $visit): void
    {
        if (! in_array($visit->status, ['proposed', 'scheduled'], true)) {
            throw new HttpException(422, 'Only open visits can be marked no-show.');
        }
        $visit->forceFill(['status' => 'no_show'])->save();
        LeadActivityService::record($visit->lead_id, 'visit_no_show');
    }

    public function cancel(SiteVisit $visit): void
    {
        if (! in_array($visit->status, ['proposed', 'scheduled'], true)) {
            throw new HttpException(422, 'Only open visits can be cancelled.');
        }
        $visit->forceFill(['status' => 'cancelled'])->save();
        LeadActivityService::record($visit->lead_id, 'visit_cancelled');
    }
}
