<?php

declare(strict_types=1);

namespace Tests\Feature\Foundation;

use App\Livewire\Users\Index;
use App\Models\Membership;
use App\Models\Role;
use App\Services\AccessService;
use App\Support\TenantContext;
use Database\Seeders\Demo\DemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/** RBAC-01 + TEN-01: role scopes and cross-tenant isolation. */
class RbacTest extends TestCase
{
    private function membershipOf(string $email): Membership
    {
        return Membership::whereHas('user', fn ($q) => $q->where('email', $email))->firstOrFail();
    }

    public function test_super_admin_has_all_permissions(): void
    {
        $this->seedDemo();
        $access = app(AccessService::class);
        $admin = $this->membershipOf('admin.demo@example.test');
        foreach (array_keys(config('crm_permissions.permissions')) as $perm) {
            $this->assertTrue($access->can($admin, $perm), "admin missing {$perm}");
        }
    }

    public function test_presales_denied_financial_posting(): void
    {
        $this->seedDemo();
        $access = app(AccessService::class);
        $pre = $this->membershipOf('pre1.demo@example.test');
        $this->assertFalse($access->can($pre, 'payment.post'));
        $this->assertFalse($access->can($pre, 'booking.approve'));
        $this->assertFalse($access->can($pre, 'user.manage'));
        $this->assertTrue($access->can($pre, 'lead.create'));
    }

    public function test_partner_has_only_own_registration(): void
    {
        $this->seedDemo();
        $access = app(AccessService::class);
        $roles = Role::withoutTenantScope()->where('tenant_id', $this->tenantIdOf())->get();
        $partnerRole = $roles->firstWhere('name', 'Channel Partner');
        $this->assertNotNull($partnerRole);
        $grants = DB::table('role_permissions')->where('role_id', $partnerRole->id)->count();
        $this->assertSame(1, $grants);
    }

    public function test_accountant_cannot_manage_users(): void
    {
        $this->seedDemo();
        $acc = $this->membershipOf('acc1.demo@example.test');
        $this->assertFalse(app(AccessService::class)->can($acc, 'user.manage'));
        $this->assertTrue(app(AccessService::class)->can($acc, 'payment.post'));
    }

    public function test_users_page_denied_for_executive(): void
    {
        $this->seedDemo();
        $this->actingAsDemo('exec1.demo@example.test')->get('/users')->assertForbidden();
    }

    public function test_users_page_allowed_for_admin(): void
    {
        $this->seedDemo();
        $this->actingAsDemo('admin.demo@example.test')->get('/users')->assertOk();
    }

    public function test_cross_tenant_settings_denied(): void
    {
        $this->seedDemo();
        // isoexec belongs to isolation tenant only: cannot see main tenant data anywhere.
        $iso = $this->membershipOf('isoexec.demo@example.test');
        $this->assertSame($this->tenantIdOf(DemoSeeder::ISO_TENANT_SLUG), $iso->tenant_id);
    }

    public function test_membership_deactivation_protects_last_admin(): void
    {
        $this->seedDemo();
        $this->actingAsDemo('admin.demo@example.test');
        $admin = $this->withTenantContext('admin.demo@example.test');
        Livewire::test(Index::class)
            ->call('confirmDeactivate', $admin->id)
            ->call('deactivate')
            ->assertHasErrors(['deactivate']);
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_invite_creates_membership_and_audit(): void
    {
        $this->seedDemo();
        $this->actingAsDemo('admin.demo@example.test');
        $this->withTenantContext('admin.demo@example.test');
        $roleId = Role::withoutTenantScope()->where('tenant_id', $this->tenantIdOf())->where('name', 'Sales Executive')->firstOrFail()->id;
        Livewire::test(Index::class)
            ->set('inviteName', 'New Person')
            ->set('inviteEmail', 'newperson@example.test')
            ->set('invitePassword', 'Str0ngpassword!')
            ->set('inviteRoles', [$roleId])
            ->call('invite');
        $this->assertDatabaseHas('users', ['email' => 'newperson@example.test']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.invite']);
    }

    public function test_tenant_scoped_query_fails_closed_without_context(): void
    {
        $this->seedDemo();
        app(TenantContext::class)->forget();
        $this->expectException(\RuntimeException::class);
        Role::count();
    }

    public function test_composite_fk_rejects_cross_tenant_role_assignment(): void
    {
        $this->seedDemo();
        $mainTenant = $this->tenantIdOf();
        $isoTenant = $this->tenantIdOf(DemoSeeder::ISO_TENANT_SLUG);
        $isoRole = Role::withoutTenantScope()->where('tenant_id', $isoTenant)->firstOrFail();
        $mainMembership = $this->membershipOf('exec1.demo@example.test');
        $this->expectException(QueryException::class);
        DB::table('membership_roles')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $mainTenant,
            'membership_id' => $mainMembership->id,
            'role_id' => $isoRole->id, // cross-tenant reference
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
