<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Domain\Inventory\InventoryService;
use App\Models\Configuration;
use App\Models\Floor;
use App\Models\Membership;
use App\Models\Project;
use App\Models\Tenant;
use App\Models\Tower;
use App\Models\Unit;
use App\Models\UnitPriceVersion;
use Illuminate\Database\Seeder;

/**
 * P2 demo: projects, towers, floors, configurations, units and price versions.
 * Deterministic, idempotent via stable keys; a few units held/blocked for realism.
 */
class DemoSeedProjects extends Seeder
{
    public function run(): void
    {
        DemoSupport::seedRng(202);
        $tenant = Tenant::where('slug', DemoSeeder::MAIN_TENANT_SLUG)->firstOrFail();
        $admin = Membership::where('tenant_id', $tenant->id)->whereHas('user', fn ($q) => $q->where('email', 'admin.demo@example.test'))->firstOrFail();

        $projects = [
            ['key' => 'astra', 'name' => 'Astra Heights', 'code' => 'AST', 'city' => 'Pune', 'developer' => 'Optimax Demo Builders', 'rera' => 'P52100000001', 'towers' => ['A' => 8, 'B' => 8], 'upf' => 4],
            ['key' => 'meadow', 'name' => 'Meadow Vista', 'code' => 'MDV', 'city' => 'Pune', 'developer' => 'Optimax Demo Builders', 'rera' => 'P52100000002', 'towers' => ['C' => 6], 'upf' => 3],
        ];

        $configTemplates = [
            ['name' => '1BHK', 'super' => 620, 'rate' => 6800],
            ['name' => '2BHK', 'super' => 1050, 'rate' => 7400],
            ['name' => '3BHK', 'super' => 1480, 'rate' => 8100],
        ];

        foreach ($projects as $pi => $p) {
            $project = Project::withoutTenantScope()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'code' => $p['code']],
                [
                    'id' => DemoSupport::uuid('project:'.$p['key']),
                    'name' => $p['name'],
                    'slug' => strtolower($p['code']).'-demo',
                    'city' => $p['city'],
                    'developer' => $p['developer'],
                    'rera_number' => $p['rera'],
                    'status' => 'active',
                ]
            );

            $configs = [];
            foreach ($configTemplates as $ci => $ct) {
                $configs[$ci] = Configuration::withoutTenantScope()->firstOrCreate(
                    ['tenant_id' => $tenant->id, 'project_id' => $project->id, 'name' => $ct['name']],
                    [
                        'id' => DemoSupport::uuid('config:'.$p['key'].':'.$ct['name']),
                        'super_area' => $ct['super'],
                        'carpet_area' => round($ct['super'] * 0.72, 2),
                    ]
                );
            }

            foreach ($p['towers'] as $towerKey => $floorCount) {
                $tower = Tower::withoutTenantScope()->firstOrCreate(
                    ['tenant_id' => $tenant->id, 'project_id' => $project->id, 'name' => 'Tower '.$towerKey],
                    ['id' => DemoSupport::uuid('tower:'.$p['key'].':'.$towerKey), 'sort_order' => ord($towerKey) - 65]
                );

                for ($floor = 1; $floor <= $floorCount; $floor++) {
                    $floorModel = Floor::withoutTenantScope()->firstOrCreate(
                        ['tenant_id' => $tenant->id, 'tower_id' => $tower->id, 'name' => 'Floor '.$floor],
                        ['id' => DemoSupport::uuid('floor:'.$p['key'].':'.$towerKey.':'.$floor), 'level_number' => $floor]
                    );

                    for ($u = 1; $u <= $p['upf']; $u++) {
                        $unitNumber = $towerKey.'-'.$floor.str_pad((string) $u, 2, '0');
                        $configIndex = ($floor + $u + $pi) % count($configs);
                        $config = $configs[$configIndex];
                        $rate = $configTemplates[$configIndex]['rate'];
                        $unit = Unit::withoutTenantScope()->firstOrCreate(
                            ['tenant_id' => $tenant->id, 'project_id' => $project->id, 'unit_number' => $unitNumber],
                            [
                                'id' => DemoSupport::uuid('unit:'.$p['key'].':'.$unitNumber),
                                'tower_id' => $tower->id,
                                'floor_id' => $floorModel->id,
                                'configuration_id' => $config->id,
                                'status' => 'available',
                                'super_area' => $config->super_area,
                                'carpet_area' => $config->carpet_area,
                            ]
                        );

                        // Price version history: launch price, then one revision.
                        if (! UnitPriceVersion::withoutTenantScope()->where('unit_id', $unit->id)->exists()) {
                            $base = (int) round($rate * (float) $config->super_area * 100);
                            $floorPremium = ($floor - 1) * 25000 * 100 / 100; // ₹25k per floor rise (paise math below)
                            $launch = $base + (int) (($floor - 1) * 25000 * 100);
                            UnitPriceVersion::create([
                                'tenant_id' => $tenant->id,
                                'id' => DemoSupport::uuid('pv:'.$unit->id.':launch'),
                                'unit_id' => $unit->id,
                                'base_amount_paise' => $launch,
                                'rate_per_area' => $rate,
                                'effective_at' => DemoSupport::clock()->subMonths(8),
                                'source' => 'launch',
                                'actor_membership_id' => $admin->id,
                            ]);
                            UnitPriceVersion::create([
                                'tenant_id' => $tenant->id,
                                'id' => DemoSupport::uuid('pv:'.$unit->id.':rev1'),
                                'unit_id' => $unit->id,
                                'base_amount_paise' => $launch + (int) round($launch * 0.04),
                                'rate_per_area' => $rate,
                                'effective_at' => DemoSupport::clock()->subMonths(2),
                                'source' => 'revision',
                                'actor_membership_id' => $admin->id,
                            ]);
                        }
                    }
                }
            }
        }

        // Realistic state: one blocked unit, two short holds (won't be expired at seed time).
        $blockedUnit = Unit::withoutTenantScope()->where('tenant_id', $tenant->id)->where('unit_number', 'A-101')->first();
        if ($blockedUnit && $blockedUnit->status === 'available') {
            app(InventoryService::class)->withUnitLock($blockedUnit->id, function ($unit) {
                $unit->forceFill(['status' => 'blocked', 'version' => $unit->version + 1])->save();
            }, $tenant->id);
        }
    }
}
