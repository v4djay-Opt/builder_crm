<?php

declare(strict_types=1);

namespace App\Livewire\Users;

use App\Models\Membership;
use App\Models\Role;
use App\Models\User;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showInvite = false;

    public string $inviteName = '';

    public string $inviteEmail = '';

    public string $invitePassword = '';

    public array $inviteRoles = [];

    public bool $confirmingDeactivate = false;

    public ?string $deactivateId = null;

    private function membership(): Membership
    {
        return app(TenantContext::class)->membership();
    }

    private function authorizeAccess(): void
    {
        abort_unless(app(AccessService::class)->can($this->membership(), 'user.manage'), 403);
    }

    public function invite(): void
    {
        $this->authorizeAccess();
        $this->validate([
            'inviteName' => ['required', 'string', 'min:2', 'max:150'],
            'inviteEmail' => ['required', 'email', 'max:190'],
            'invitePassword' => ['required', Password::min(10)->mixedCase()->numbers()],
            'inviteRoles' => ['required', 'array', 'min:1'],
        ]);

        $tenant = app(TenantContext::class)->tenant();
        $email = strtolower(trim($this->inviteEmail));

        // Prevent assigning a role the actor doesn't hold themselves (no grant escalation).
        $actorPerms = app(AccessService::class)->permissionCodes($this->membership());
        $isAdmin = app(AccessService::class)->isTenantAdmin($this->membership());

        DB::transaction(function () use ($email, $tenant, $actorPerms, $isAdmin) {
            $user = User::firstOrCreate(['email' => $email], ['name' => trim($this->inviteName), 'password' => Hash::make($this->invitePassword)]);
            $user->forceFill(['name' => trim($this->inviteName), 'password' => Hash::make($this->invitePassword), 'is_active' => true, 'password_changed_at' => now()])->save();

            $membership = Membership::firstOrCreate(
                ['tenant_id' => $tenant->id, 'user_id' => $user->id],
                ['is_active' => true]
            );
            $membership->forceFill(['is_active' => true])->save();

            foreach ($this->inviteRoles as $roleId) {
                $role = Role::withoutTenantScope()->where('tenant_id', $tenant->id)->findOrFail($roleId);
                if (! $isAdmin) {
                    $rolePerms = DB::table('role_permissions')
                        ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                        ->where('role_permissions.role_id', $role->id)
                        ->pluck('permissions.code');
                    foreach ($rolePerms as $perm) {
                        if (! in_array($perm, $actorPerms, true)) {
                            abort(403, "You cannot grant {$perm}, which you do not hold.");
                        }
                    }
                }
                DB::table('membership_roles')->updateOrInsert(
                    ['membership_id' => $membership->id, 'role_id' => $role->id],
                    ['id' => (string) Str::uuid(), 'tenant_id' => $tenant->id, 'updated_at' => now(), 'created_at' => now()]
                );
            }

            app(AuditService::class)->record('user.invite', 'membership', $membership->id, ['email' => $email]);
        });

        $this->reset(['showInvite', 'inviteName', 'inviteEmail', 'invitePassword', 'inviteRoles']);
        $this->dispatch('crm:toast', message: 'User invited', kind: 'success')->self();
    }

    public function confirmDeactivate(string $membershipId): void
    {
        $this->authorizeAccess();
        $this->deactivateId = $membershipId;
        $this->confirmingDeactivate = true;
    }

    public function deactivate(): void
    {
        $this->authorizeAccess();
        $membership = Membership::where('tenant_id', app(TenantContext::class)->tenantId())->findOrFail($this->deactivateId);

        // No self-deactivation; protect last active tenant admin.
        if ($membership->id === $this->membership()->id) {
            $this->addError('deactivate', 'You cannot deactivate your own membership.');
            $this->confirmingDeactivate = false;

            return;
        }

        DB::transaction(function () use ($membership) {
            $isTargetAdmin = app(AccessService::class)->isTenantAdmin($membership);
            if ($isTargetAdmin) {
                $admins = Membership::where('tenant_id', $membership->tenant_id)->where('is_active', true)->get()
                    ->filter(fn ($m) => app(AccessService::class)->isTenantAdmin($m));
                if ($admins->count() <= 1) {
                    abort(422, 'Cannot deactivate the last active company admin.');
                }
            }
            $membership->forceFill(['is_active' => false])->save();
            // Invalidate sessions for this user.
            DB::table('sessions')->where('user_id', $membership->user_id)->delete();
            app(AuditService::class)->record('user.deactivate', 'membership', $membership->id);
        });

        $this->reset(['confirmingDeactivate', 'deactivateId']);
    }

    public function render()
    {
        $this->authorizeAccess();
        $tenantId = app(TenantContext::class)->tenantId();
        $rows = Membership::with(['user', 'roles'])
            ->where('tenant_id', $tenantId)
            ->when($this->search, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', '%'.$this->search.'%')->orWhere('email', 'like', '%'.$this->search.'%')))
            ->orderBy('created_at')
            ->paginate(15);
        $roles = Role::withoutTenantScope()->where('tenant_id', $tenantId)->orderBy('name')->get();

        return view('livewire.users.index', ['rows' => $rows, 'roles' => $roles]);
    }
}
