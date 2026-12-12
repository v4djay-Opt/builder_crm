<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\Team;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Progressive deterministic demo seed. Each phase is idempotent via stable keys.
 * Runs ONLY when DEMO_MODE=true, env != production, and the DB is allow-listed.
 */
class DemoSeeder extends Seeder
{
    public const MAIN_TENANT_SLUG = 'demo-optimax-builders';

    public const ISO_TENANT_SLUG = 'demo-isolation-realty';

    public function __construct(
        private TenantProvisioner $provisioner,
    ) {}

    public static function guardOrFail(): void
    {
        $db = config('database.connections.mysql.database');
        $allowed = array_filter(array_map('trim', explode(',', (string) env('DEMO_ALLOWED_DATABASES', ''))));
        if (! env('DEMO_MODE', false)) {
            throw new \RuntimeException('DEMO_MODE is not true; refusing to seed demo data.');
        }
        if (app()->environment('production')) {
            throw new \RuntimeException('Demo seed is forbidden in production.');
        }
        if (! in_array($db, $allowed, true)) {
            throw new \RuntimeException("Database '{$db}' is not in DEMO_ALLOWED_DATABASES; refusing to touch it.");
        }
    }

    public function runPhase(int $phase): void
    {
        self::guardOrFail();
        $method = 'phase'.$phase;
        if (! method_exists($this, $method)) {
            throw new \InvalidArgumentException("No such demo phase: {$phase}");
        }
        $this->{$method}();
    }

    public function runAll(): void
    {
        foreach (range(1, 7) as $phase) {
            $this->runPhase($phase);
        }
    }

    // ---------- P1: tenants, roles, users, teams ----------
    public function phase1(): void
    {
        DemoSupport::seedRng(101);
        $password = env('DEMO_ADMIN_PASSWORD');
        if (! $password) {
            throw new \RuntimeException('DEMO_ADMIN_PASSWORD missing; set it in .env (local dev only).');
        }
        $hash = Hash::make($password);

        $main = Tenant::firstOrCreate(
            ['slug' => self::MAIN_TENANT_SLUG],
            [
                'id' => DemoSupport::uuid('tenant:main'),
                'name' => 'Optimax Demo Builders',
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'is_demo' => true,
                'branding' => ['primary' => '#2359C4', 'company' => 'Optimax Demo Builders', 'tagline' => 'Demo homes LLP'],
            ]
        );
        $iso = Tenant::firstOrCreate(
            ['slug' => self::ISO_TENANT_SLUG],
            ['id' => DemoSupport::uuid('tenant:iso'), 'name' => 'Isolation Demo Realty', 'timezone' => 'Asia/Kolkata', 'is_demo' => true]
        );

        foreach ([$main, $iso] as $tenant) {
            $this->provisioner->provisionRoles($tenant);
        }

        // Users: deterministic names/emails. Roles per doc 16 P1.
        $roster = [
            // [key, name, role presets, team]
            ['admin', 'Demo Admin', ['Super Admin'], null],
            ['head1', 'Rohan Kapoor', ['Sales Head'], 'North Sales'],
            ['head2', 'Meera Joshi', ['Sales Head'], 'South Sales'],
            ['mgr1', 'Arjun Malhotra', ['Sales Manager'], 'North Sales'],
            ['mgr2', 'Kavita Rao', ['Sales Manager'], 'South Sales'],
            ['exec1', 'Demo Executive One', ['Sales Executive'], 'North Sales'],
            ['exec2', 'Demo Executive Two', ['Sales Executive'], 'North Sales'],
            ['exec3', 'Demo Executive Three', ['Sales Executive'], 'North Sales'],
            ['exec4', 'Demo Executive Four', ['Sales Executive'], 'South Sales'],
            ['exec5', 'Demo Executive Five', ['Sales Executive'], 'South Sales'],
            ['exec6', 'Demo Executive Six', ['Sales Executive'], 'South Sales'],
            ['pre1', 'Demo Presales One', ['Pre-Sales Executive'], 'North Sales'],
            ['pre2', 'Demo Presales Two', ['Pre-Sales Executive'], 'South Sales'],
            ['mkt1', 'Demo Marketer', ['Marketing Manager'], null],
            ['acc1', 'Demo Accountant', ['Accountant'], null],
            ['crm1', 'Demo CRM Executive', ['CRM Executive'], null],
            ['eng1', 'Demo Engineer', ['Project Engineer'], null],
        ];

        $memberships = [];
        foreach ($roster as $i => [$key, $name, $presets, $teamName]) {
            $user = User::firstOrCreate(
                ['email' => $key.'.demo@example.test'],
                ['id' => DemoSupport::uuid('user:'.$key), 'name' => $name, 'password' => $hash, 'phone' => DemoSupport::phone(100 + $i)]
            );
            // Keep demo passwords in sync on reseed (dev-only convenience).
            $user->forceFill(['password' => $hash, 'is_active' => true])->save();
            $memberships[$key] = $this->provisioner->addMember($main, $user, $presets);
        }

        foreach (['North Sales', 'South Sales'] as $teamName) {
            $team = Team::withoutTenantScope()->firstOrCreate(
                ['tenant_id' => $main->id, 'name' => $teamName],
                ['id' => DemoSupport::uuid('team:'.$teamName)]
            );
            foreach ($roster as [$key, , , $memberTeam]) {
                if ($memberTeam === $teamName) {
                    DB::table('team_members')->updateOrInsert(
                        ['team_id' => $team->id, 'membership_id' => $memberships[$key]->id],
                        ['tenant_id' => $main->id, 'id' => DemoSupport::uuid('teammember:'.$teamName.':'.$key), 'updated_at' => now(), 'created_at' => now()]
                    );
                }
            }
        }

        // Partner users (portal memberships created fully in P6).
        for ($i = 1; $i <= 4; $i++) {
            User::firstOrCreate(
                ['email' => "partner{$i}.demo@example.test"],
                ['id' => DemoSupport::uuid('user:partner'.$i), 'name' => "Demo Partner User {$i}", 'password' => $hash, 'phone' => DemoSupport::phone(200 + $i)]
            );
        }

        // Isolation tenant: one admin + one exec, small fixture.
        $isoAdmin = User::firstOrCreate(
            ['email' => 'isoadmin.demo@example.test'],
            ['id' => DemoSupport::uuid('user:isoadmin'), 'name' => 'Isolation Admin', 'password' => $hash]
        );
        $isoAdmin->forceFill(['password' => $hash])->save();
        $this->provisioner->addMember($iso, $isoAdmin, ['Super Admin']);
        $isoExec = User::firstOrCreate(
            ['email' => 'isoexec.demo@example.test'],
            ['id' => DemoSupport::uuid('user:isoexec'), 'name' => 'Isolation Executive', 'password' => $hash]
        );
        $isoExec->forceFill(['password' => $hash])->save();
        $this->provisioner->addMember($iso, $isoExec, ['Sales Executive']);
    }

    // Phases 2-7 implemented in later milestones.
    public function phase2(): void
    {
        (new DemoSeedProjects)->run();
    }

    public function phase3(): void
    {
        (new DemoSeedLeads)->run();
    }

    public function phase4(): void
    {
        (new DemoSeedBookings)->run();
    }

    public function phase5(): void
    {
        (new DemoSeedCollections)->run();
    }

    public function phase6(): void
    {
        (new DemoSeedPartners)->run();
    }

    public function phase7(): void
    {
        (new DemoSeedIntegrations)->run();
    }
}
