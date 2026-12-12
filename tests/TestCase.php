<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioner;
use App\Support\TenantContext;
use Database\Seeders\Demo\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * All tests run against real MySQL 8.4 (builder_crm_test) — never SQLite —
 * so locking, composite FKs and strict-mode behavior match production.
 * QUEUE_CONNECTION stays "database" in most tests to exercise the real queue.
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function seedDemo(int $phase = 1): void
    {
        (new DemoSeeder(app(TenantProvisioner::class)))->runPhase($phase);
    }

    /** Log in a seeded demo user and set tenant context for further calls. */
    protected function actingAsDemo(string $email = 'admin.demo@example.test'): static
    {
        $user = User::where('email', $email)->firstOrFail();

        return $this->actingAs($user);
    }

    /** Set the TenantContext singleton the way ResolveTenant middleware does in HTTP. */
    protected function withTenantContext(string $email = 'admin.demo@example.test'): Membership
    {
        $membership = Membership::with(['tenant', 'user'])
            ->whereHas('user', fn ($q) => $q->where('email', $email))
            ->firstOrFail();
        app(TenantContext::class)->set($membership->tenant, $membership, $membership->user);

        return $membership;
    }

    protected function tenantIdOf(string $slug = DemoSeeder::MAIN_TENANT_SLUG): string
    {
        return Tenant::where('slug', $slug)->firstOrFail()->id;
    }
}
