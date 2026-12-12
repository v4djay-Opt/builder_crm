<?php

declare(strict_types=1);

namespace App\Domain\Automation;

use App\Models\AutomationRule;
use App\Models\AutomationRun;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Membership;
use App\Models\Notification;
use App\Support\TenantContext;
use Illuminate\Support\Str;

/**
 * Deterministic rule engine (docs/12). Rules fire once per subject (unique run rows);
 * actions are concrete CRM operations — no freeform scripting.
 */
class AutomationEngine
{
    public function fire(string $trigger, Lead $lead): int
    {
        $tenantId = app(TenantContext::class)->requireTenantId();
        $fired = 0;
        $rules = AutomationRule::where('trigger', $trigger)->where('enabled', true)->get();
        foreach ($rules as $rule) {
            // once-per-subject: unique key makes re-fire idempotent
            if (AutomationRun::where('rule_id', $rule->id)->where('subject_type', 'lead')->where('subject_id', $lead->id)->exists()) {
                continue;
            }
            if (! $this->conditionsPass($rule, $lead)) {
                continue;
            }
            $detail = $this->execute($rule, $lead);
            $run = new AutomationRun([
                'rule_id' => $rule->id,
                'subject_type' => 'lead',
                'subject_id' => $lead->id,
                'result' => $detail ? 'fired' : 'skipped',
                'detail' => $detail,
            ]);
            $run->tenant_id = $tenantId;
            $run->save();
            if ($detail) {
                $rule->increment('run_count');
                $fired++;
            }
        }

        return $fired;
    }

    private function conditionsPass(AutomationRule $rule, Lead $lead): bool
    {
        $conditions = $rule->conditions ?? [];
        foreach ($conditions as $key => $expected) {
            $pass = match ($key) {
                'source' => $lead->source === $expected,
                'project_id' => $lead->project_id === $expected,
                'min_score' => (int) $lead->score >= (int) $expected,
                default => true,
            };
            if (! $pass) {
                return false;
            }
        }

        return true;
    }

    private function execute(AutomationRule $rule, Lead $lead): ?string
    {
        $config = $rule->action_config ?? [];

        return match ($rule->action) {
            'create_followup' => $this->createFollowUp($lead, $config),
            'mark_priority' => $this->markPriority($lead, $config),
            'notify' => $this->notify($lead, $config),
            'assign_owner' => $this->assignOwner($lead, $config),
            default => null,
        };
    }

    private function createFollowUp(Lead $lead, array $config): string
    {
        $assignee = $lead->owner_membership_id ?? Membership::where('tenant_id', $lead->tenant_id)->value('id');
        if (! $assignee) {
            return null;
        }
        $followUp = new FollowUp([
            'lead_id' => $lead->id,
            'assignee_membership_id' => $assignee,
            'type' => $config['type'] ?? 'call',
            'due_at' => now()->addHours((int) ($config['due_in_hours'] ?? 24)),
            'note' => $config['note'] ?? 'Auto-created by automation rule',
        ]);
        $followUp->tenant_id = $lead->tenant_id;
        $followUp->save();

        return 'followup:'.$followUp->id;
    }

    private function markPriority(Lead $lead, array $config): ?string
    {
        if (($lead->priority ?? 'normal') === ($config['priority'] ?? 'high')) {
            return null;
        }
        $lead->forceFill(['priority' => $config['priority'] ?? 'high'])->save();

        return 'priority:'.($config['priority'] ?? 'high');
    }

    private function notify(Lead $lead, array $config): string
    {
        $targets = [];
        if (! empty($config['notify_owner']) && $lead->owner_membership_id) {
            $targets[] = $lead->owner_membership_id;
        }
        foreach (($config['membership_ids'] ?? []) as $id) {
            $targets[] = $id;
        }
        foreach (array_unique($targets) as $membershipId) {
            $notification = new Notification([
                'membership_id' => $membershipId,
                'type' => 'automation',
                'title' => $config['title'] ?? 'Automation triggered',
                'body' => ($config['body'] ?? 'Rule fired for lead').' — '.($lead->contact?->name ?? ''),
                'data' => ['lead_id' => $lead->id, 'url' => '/leads/'.$lead->id],
            ]);
            $notification->tenant_id = $lead->tenant_id;
            $notification->save();
        }

        return 'notified:'.count($targets);
    }

    private function assignOwner(Lead $lead, array $config): ?string
    {
        if ($lead->owner_membership_id) {
            return null; // never overwrite ownership
        }
        $membershipId = $config['membership_id'] ?? null;
        if (! $membershipId || ! Membership::where('tenant_id', $lead->tenant_id)->where('id', $membershipId)->exists()) {
            return null;
        }
        $lead->forceFill(['owner_membership_id' => $membershipId])->save();

        return 'assigned:'.$membershipId;
    }
}
