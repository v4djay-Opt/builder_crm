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

        return $roles;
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
