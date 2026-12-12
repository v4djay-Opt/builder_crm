<?php

declare(strict_types=1);

namespace App\Domain\Leads;

use App\Models\AssignmentRule;
use App\Models\Lead;
use App\Models\Membership;
use App\Models\RoundRobinCursor;
use Illuminate\Support\Facades\DB;

/**
 * Assignment priority (docs/06): explicit mapped owner → project/team rule → round robin
 * among active eligible users with project access → unassigned. Atomic cursor, no
 * assignment to deactivated users.
 */
class AssignmentService
{
    public function assign(Lead $lead): ?Membership
    {
        // 1-2: rules, ordered by priority
        $rules = AssignmentRule::where('active', true)
            ->where(function ($q) use ($lead) {
                $q->whereNull('project_id')->orWhere('project_id', $lead->project_id);
            })
            ->where(function ($q) use ($lead) {
                $q->whereNull('source')->orWhere('source', $lead->source);
            })
            ->orderBy('priority')
            ->get();

        foreach ($rules as $rule) {
            if ($rule->owner_membership_id) {
                $owner = Membership::where('id', $rule->owner_membership_id)->where('is_active', true)->first();
                if ($owner) {
                    return $this->applyOwner($lead, $owner, 'rule:'.$rule->id);
                }
            }
            if ($rule->team_id) {
                $lead->forceFill(['team_id' => $rule->team_id])->save();
                $owner = $this->roundRobin('team:'.$rule->team_id, $this->teamPool($rule->team_id));
                if ($owner) {
                    return $this->applyOwner($lead, $owner, 'rule:'.$rule->id);
                }
            }
        }

        // 3: round robin across active sales-eligible members
        $owner = $this->roundRobin('tenant', $this->tenantPool());

        return $owner ? $this->applyOwner($lead, $owner, 'round_robin') : null;
    }

    public function reassign(Lead $lead, Membership $owner, string $reason): void
    {
        $previous = $lead->owner_membership_id;
        $this->applyOwner($lead, $owner, 'manual:'.$reason);
        LeadActivityService::record($lead->id, 'assignment', [
            'from' => $previous, 'to' => $owner->id, 'reason' => $reason,
        ]);
    }

    private function applyOwner(Lead $lead, Membership $owner, string $via): Membership
    {
        $lead->forceFill([
            'owner_membership_id' => $owner->id,
            'status' => $lead->status === 'unassigned' ? 'open' : $lead->status,
        ])->save();

        return $owner;
    }

    /** Atomic cursor advance inside transaction; deterministic order by membership id. */
    private function roundRobin(string $poolKey, array $eligibleIds): ?Membership
    {
        if ($eligibleIds === []) {
            return null;
        }
        sort($eligibleIds);

        return DB::transaction(function () use ($poolKey, $eligibleIds) {
            $cursor = RoundRobinCursor::where('pool_key', $poolKey)->lockForUpdate()->first();
            if (! $cursor) {
                $cursor = new RoundRobinCursor(['pool_key' => $poolKey, 'counter' => 0]);
                $cursor->tenant_id = app(\App\Support\TenantContext::class)->requireTenantId();
                $cursor->save();
                $cursor->refresh();
            }
            $next = $eligibleIds[$cursor->counter % count($eligibleIds)];
            $cursor->forceFill(['counter' => $cursor->counter + 1, 'last_membership_id' => $next])->save();

            return Membership::where('id', $next)->where('is_active', true)->first();
        });
    }

    private function tenantPool(): array
    {
        return Membership::where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['Sales Executive', 'Sales Manager', 'Pre-Sales Executive']))
            ->pluck('id')->all();
    }

    private function teamPool(string $teamId): array
    {
        return Membership::where('is_active', true)
            ->whereIn('id', \Illuminate\Support\Facades\DB::table('team_members')->where('team_id', $teamId)->pluck('membership_id'))
            ->pluck('id')->all();
    }
}
