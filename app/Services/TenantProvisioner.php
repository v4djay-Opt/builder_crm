<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Membership;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantProvisioner
{
    /** Sync the global permission catalog. Safe to run repeatedly. */
    public function syncPermissions(): void
    {
        foreach (config('crm_permissions.permissions') as $code => $description) {
            Permission::firstOrCreate(['code' => $code], ['description' => $description]);
        }
    }

    /**
     * Create preset roles + permission grants for a tenant. Idempotent per preset.
     *
     * @return array<string, Role> preset => role
     */
    public function provisionRoles(Tenant $tenant): array
    {
        $this->syncPermissions();
        $allPerms = Permission::all()->keyBy('code');
        $roles = [];

        DB::transaction(function () use ($tenant, $allPerms, &$roles) {
            foreach (config('crm_permissions.presets') as $preset => $grants) {
                $role = Role::withoutTenantScope()->firstOrCreate(
                    ['tenant_id' => $tenant->id, 'name' => $preset],
                    ['preset' => Str::slug($preset), 'is_system' => true]
                );
                $roles[$preset] = $role;

                $wanted = $grants === ['*' => 'tenant']
                    ? collect($allPerms)->map(fn ($p) => 'tenant')->all()
                    : $grants;

                foreach ($wanted as $code => $scope) {
                    $permission = $allPerms->get($code);
                    if (! $permission) {
                        continue;
                    }
                    DB::table('role_permissions')->updateOrInsert(
                        ['role_id' => $role->id, 'permission_id' => $permission->id],
                        ['id' => (string) Str::uuid(), 'tenant_id' => $tenant->id, 'scope' => $scope, 'updated_at' => now(), 'created_at' => now()]
                    );
                }
            }
        });

        $this->provisionPipeline($tenant);

        return $roles;
    }

    /** Default pipeline stages per docs/06 — system keys protected, custom stages allowed. */
    public function provisionPipeline(Tenant $tenant): void
    {
        $stages = [
            ['new', 'New', 1, false, '#64748B'],
            ['contacted', 'Contacted', 2, false, '#2563EB'],
            ['qualified', 'Qualified', 3, false, '#7C3AED'],
            ['visit_planned', 'Site Visit Planned', 4, false, '#D97706'],
            ['visit_done', 'Site Visit Done', 5, false, '#0891B2'],
            ['negotiation', 'Negotiation', 6, false, '#DB2777'],
            ['booking_pending', 'Booking Pending', 7, false, '#EA580C'],
            ['won', 'Booked / Won', 8, true, '#16A34A'],
            ['lost', 'Lost / Invalid', 9, true, '#DC2626'],
        ];
        foreach ($stages as [$key, $name, $order, $terminal, $color]) {
            \App\Models\PipelineStage::withoutTenantScope()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'system_key' => $key],
                ['name' => $name, 'sort_order' => $order, 'is_terminal' => $terminal, 'is_system' => true, 'color' => $color]
            );
        }
    }

    /** Create a membership and attach roles by preset name. */
    public function addMember(Tenant $tenant, User $user, array $presets, bool $partnerPortal = false): Membership
    {
        $roles = $this->provisionRoles($tenant);
        $membership = Membership::firstOrCreate(
            ['tenant_id' => $tenant->id, 'user_id' => $user->id],
            ['is_active' => true, 'is_partner_portal' => $partnerPortal]
        );

        foreach ($presets as $preset) {
            if (! isset($roles[$preset])) {
                continue;
            }
            DB::table('membership_roles')->updateOrInsert(
                ['membership_id' => $membership->id, 'role_id' => $roles[$preset]->id],
                ['id' => (string) Str::uuid(), 'tenant_id' => $tenant->id, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        return $membership;
    }
}
