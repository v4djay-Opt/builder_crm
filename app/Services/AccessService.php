<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Membership;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Central authorization. Deny by default. Frontend hiding is never a boundary;
 * every action/list/count/export/download must pass through here.
 *
 * Scope resolution:
 *  - tenant: permission applies anywhere in tenant
 *  - project: only for projects the membership is assigned to (membership_projects)
 *  - team: only for records owned by members of the membership's teams
 *  - own: only records owned by the membership itself
 */
class AccessService
{
    /**
     * @return array{scope:string, permission:string}[]
     */
    public function grantsFor(Membership $membership): array
    {
        return DB::table('membership_roles as mr')
            ->join('role_permissions as rp', function ($j) use ($membership) {
                $j->on('rp.role_id', '=', 'mr.role_id')->where('rp.tenant_id', '=', $membership->tenant_id);
            })
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('mr.tenant_id', $membership->tenant_id)
            ->where('mr.membership_id', $membership->id)
            ->select(['p.code as permission', 'rp.scope'])
            ->get()
            ->map(fn ($r) => ['permission' => $r->permission, 'scope' => $r->scope])
            ->all();
    }

    /** All permission codes the membership holds, ignoring scope. */
    public function permissionCodes(Membership $membership): array
    {
        return array_values(array_unique(array_column($this->grantsFor($membership), 'permission')));
    }

    /**
     * Can the membership perform $permission within optional project / owner context?
     * Rank: tenant > project > team > own. Weakest applicable scope wins access.
     */
    public function can(Membership $membership, string $permission, ?string $projectId = null, ?string $ownerMembershipId = null): bool
    {
        if (! $membership->is_active) {
            return false;
        }

        foreach ($this->grantsFor($membership) as $grant) {
            if ($grant['permission'] !== $permission) {
                continue;
            }
            switch ($grant['scope']) {
                case 'tenant':
                    return true;
                case 'project':
                    if ($projectId === null) {
                        return true; // list-level access; per-row filtering applied separately
                    }
                    if ($this->projectIds($membership)->contains($projectId)) {
                        return true;
                    }
                    break;
                case 'team':
                    if ($ownerMembershipId === null) {
                        return true; // list-level; per-row filtering applied separately
                    }
                    if ($ownerMembershipId === $membership->id || $this->teamMembershipIds($membership)->contains($ownerMembershipId)) {
                        return true;
                    }
                    break;
                case 'own':
                    if ($ownerMembershipId === null || $ownerMembershipId === $membership->id) {
                        return true;
                    }
                    break;
            }
        }

        return false;
    }

    /** Strongest scope the membership holds for a permission: tenant|project|team|own|null */
    public function scopeFor(Membership $membership, string $permission): ?string
    {
        $rank = ['tenant' => 4, 'project' => 3, 'team' => 2, 'own' => 1];
        $best = null;
        foreach ($this->grantsFor($membership) as $grant) {
            if ($grant['permission'] !== $permission) {
                continue;
            }
            if ($best === null || $rank[$grant['scope']] > $rank[$best]) {
                $best = $grant['scope'];
            }
        }

        return $best;
    }

    public function projectIds(Membership $membership): Collection
    {
        return DB::table('membership_projects')
            ->where('tenant_id', $membership->tenant_id)
            ->where('membership_id', $membership->id)
            ->pluck('project_id');
    }

    /** Membership IDs of everyone in the same teams as $membership (including itself). */
    public function teamMembershipIds(Membership $membership): Collection
    {
        $teamIds = DB::table('team_members')
            ->where('tenant_id', $membership->tenant_id)
            ->where('membership_id', $membership->id)
            ->pluck('team_id');

        return DB::table('team_members')
            ->where('tenant_id', $membership->tenant_id)
            ->whereIn('team_id', $teamIds)
            ->pluck('membership_id')
            ->push($membership->id)
            ->unique()
            ->values();
    }

    public function teamIds(Membership $membership): Collection
    {
        return DB::table('team_members')
            ->where('tenant_id', $membership->tenant_id)
            ->where('membership_id', $membership->id)
            ->pluck('team_id');
    }

    /** True if membership holds the tenant-wide admin permission. */
    public function isTenantAdmin(Membership $membership): bool
    {
        return $this->scopeFor($membership, 'settings.manage') === 'tenant'
            && in_array('user.manage', $this->permissionCodes($membership), true);
    }
}
