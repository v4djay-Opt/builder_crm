<?php

declare(strict_types=1);

namespace App\Livewire\Users;

use App\Models\Permission;
use App\Models\Role;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class Roles extends Component
{
    public ?string $editingRole = null;

    public string $newRoleName = '';

    /** @var array<string, string> permission_id => scope */
    public array $matrix = [];

    private function authorizeAccess(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'role.manage'), 403);
    }

    public function edit(string $roleId): void
    {
        $this->authorizeAccess();
        $tenantId = app(TenantContext::class)->tenantId();
        $role = Role::withoutTenantScope()->where('tenant_id', $tenantId)->findOrFail($roleId);
        $this->editingRole = $role->id;
        $this->matrix = DB::table('role_permissions')
            ->where('role_id', $role->id)
            ->pluck('scope', 'permission_id')
            ->all();
    }

    public function createRole(): void
    {
        $this->authorizeAccess();
        $this->validate(['newRoleName' => ['required', 'string', 'min:2', 'max:100']]);
        $tenantId = app(TenantContext::class)->tenantId();
        if (Role::withoutTenantScope()->where('tenant_id', $tenantId)->where('name', trim($this->newRoleName))->exists()) {
            $this->addError('newRoleName', 'A role with this name already exists.');

            return;
        }
        $role = new Role(['name' => trim($this->newRoleName), 'is_system' => false]);
        $role->tenant_id = $tenantId;
        $role->save();
        app(AuditService::class)->record('role.create', 'role', $role->id, ['name' => $role->name]);
        $this->newRoleName = '';
        $this->edit($role->id);
    }

    public function save(): void
    {
        $this->authorizeAccess();
        $tenantId = app(TenantContext::class)->tenantId();
        $role = Role::withoutTenantScope()->where('tenant_id', $tenantId)->findOrFail($this->editingRole);

        // No grant escalation: actor must hold every permission they assign (tenant admin exempt).
        $access = app(AccessService::class);
        $actor = app(TenantContext::class)->membership();
        $isAdmin = $access->isTenantAdmin($actor);
        $actorPerms = $access->permissionCodes($actor);

        DB::transaction(function () use ($role, $tenantId, $isAdmin, $actorPerms) {
            $valid = Permission::pluck('code', 'id');
            DB::table('role_permissions')->where('role_id', $role->id)->delete();
            foreach ($this->matrix as $permissionId => $scope) {
                if (! isset($valid[$permissionId]) || ! in_array($scope, ['tenant', 'project', 'team', 'own'], true)) {
                    continue;
                }
                if (! $isAdmin && ! in_array($valid[$permissionId], $actorPerms, true)) {
                    abort(403, 'You cannot grant a permission you do not hold.');
                }
                DB::table('role_permissions')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenantId,
                    'role_id' => $role->id,
                    'permission_id' => $permissionId,
                    'scope' => $scope,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            app(AuditService::class)->record('role.permissions.update', 'role', $role->id, ['grants' => count($this->matrix)]);
        });
    }

    public function render()
    {
        $this->authorizeAccess();
        $tenantId = app(TenantContext::class)->tenantId();

        return view('livewire.users.roles', [
            'roles' => Role::withoutTenantScope()->where('tenant_id', $tenantId)->orderBy('name')->get(),
            'permissions' => Permission::orderBy('code')->get(),
            'editingModel' => $this->editingRole ? Role::withoutTenantScope()->find($this->editingRole) : null,
        ]);
    }
}
