<?php

declare(strict_types=1);

namespace App\Livewire\Projects;

use App\Models\Configuration;
use App\Models\Floor;
use App\Models\Project;
use App\Models\Tower;
use App\Models\Unit;
use App\Models\UnitPriceVersion;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class Show extends Component
{
    public string $projectId = '';

    // structure wizard
    public bool $showWizard = false;
    public string $towerName = '';
    public int $floorCount = 10;
    public int $unitsPerFloor = 4;
    public string $unitPattern = '{tower}-{floor}{unit}';
    public string $wizardConfig = '';
    public string $baseRate = '';
    public array $wizardPreview = [];
    public bool $previewReady = false;
    public int $wizardPreviewCollisions = 0;

    // config creation
    public string $configName = '';
    public string $configSuperArea = '';

    // price version
    public string $priceUnitId = '';
    public string $priceAmount = '';
    public bool $showPriceModal = false;

    public function mount(string $projectId): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'inventory.read'), 403);
        $this->projectId = $projectId;
    }

    private function project(): Project
    {
        return Project::findOrFail($this->projectId);
    }

    private function tenantId(): string
    {
        return app(TenantContext::class)->requireTenantId();
    }

    private function canManage(): bool
    {
        return app(AccessService::class)->can(app(TenantContext::class)->membership(), 'project.manage');
    }

    public function createConfiguration(): void
    {
        abort_unless($this->canManage(), 403);
        $this->validate([
            'configName' => ['required', 'string', 'max:60'],
            'configSuperArea' => ['nullable', 'numeric', 'min:100', 'max:100000'],
        ]);
        $config = new Configuration([
            'project_id' => $this->projectId,
            'name' => trim($this->configName),
            'super_area' => $this->configSuperArea ?: null,
            'carpet_area' => $this->configSuperArea ? round((float) $this->configSuperArea * 0.72, 2) : null,
        ]);
        $config->tenant_id = $this->tenantId();
        $config->save();
        $this->reset(['configName', 'configSuperArea']);
    }

    public function previewWizard(): void
    {
        abort_unless($this->canManage(), 403);
        $this->validate([
            'towerName' => ['required', 'string', 'max:60'],
            'floorCount' => ['required', 'integer', 'min:1', 'max:60'],
            'unitsPerFloor' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $towerKey = preg_replace('/[^A-Za-z0-9]/', '', $this->towerName);
        $existing = Unit::where('project_id', $this->projectId)->pluck('unit_number')->all();

        $preview = [];
        $collisions = 0;
        for ($floor = 1; $floor <= $this->floorCount; $floor++) {
            for ($u = 1; $u <= $this->unitsPerFloor; $u++) {
                $number = str_replace(
                    ['{tower}', '{floor}', '{unit}'],
                    [$towerKey, (string) $floor, str_pad((string) $u, 2, '0')],
                    $this->unitPattern
                );
                $collision = in_array($number, $existing, true);
                if ($collision) {
                    $collisions++;
                }
                $preview[] = ['number' => $number, 'floor' => $floor, 'collision' => $collision];
            }
        }
        $this->wizardPreview = $preview;
        $this->wizardPreviewCollisions = $collisions;
        $this->previewReady = true;
    }

    public function generateUnits(): void
    {
        abort_unless($this->canManage(), 403);
        if (! $this->previewReady) {
            $this->addError('towerName', 'Preview first.');
            return;
        }
        $rate = $this->baseRate !== '' ? (float) $this->baseRate : null;
        $tenantId = $this->tenantId();
        $projectId = $this->projectId;
        $towerName = trim($this->towerName);
        $created = 0;
        $skipped = 0;

        DB::transaction(function () use (&$created, &$skipped, $rate, $tenantId, $projectId, $towerName) {
            $tower = Tower::firstOrCreate(
                ['project_id' => $projectId, 'name' => $towerName],
                ['sort_order' => Tower::where('project_id', $projectId)->count()]
            );

            $config = $this->wizardConfig ? Configuration::find($this->wizardConfig) : null;

            foreach ($this->wizardPreview as $row) {
                if ($row['collision']) {
                    $skipped++;
                    continue;
                }
                $floorNumber = $row['floor'];
                $floor = Floor::firstOrCreate(
                    ['tower_id' => $tower->id, 'name' => 'Floor '.$floorNumber],
                    ['level_number' => $floorNumber]
                );
                $unit = new Unit([
                    'project_id' => $projectId,
                    'tower_id' => $tower->id,
                    'floor_id' => $floor->id,
                    'configuration_id' => $config?->id,
                    'unit_number' => $row['number'],
                    'status' => 'available',
                    'super_area' => $config?->super_area,
                    'carpet_area' => $config?->carpet_area,
                ]);
                $unit->tenant_id = $tenantId;
                $unit->save();

                if ($rate && $config?->super_area) {
                    $paise = (int) round($rate * (float) $config->super_area * 100);
                    $pv = new UnitPriceVersion([
                        'unit_id' => $unit->id,
                        'base_amount_paise' => $paise,
                        'rate_per_area' => $rate,
                        'effective_at' => now(),
                        'source' => 'wizard',
                        'actor_membership_id' => app(TenantContext::class)->membership()?->id,
                    ]);
                    $pv->tenant_id = $tenantId;
                    $pv->save();
                }
                $created++;
            }
            app(AuditService::class)->record('project.units.generate', 'project', $projectId, ['created' => $created, 'skipped' => $skipped]);
        });

        $this->reset(['showWizard', 'wizardPreview', 'previewReady', 'towerName']);
    }

    public function startPrice(string $unitId): void
    {
        abort_unless($this->canManage(), 403);
        $this->priceUnitId = $unitId;
        $this->showPriceModal = true;
    }

    public function savePrice(): void
    {
        abort_unless($this->canManage(), 403);
        $this->validate(['priceAmount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/']]);
        $paise = \App\Support\Money::fromRupees($this->priceAmount);
        $unit = Unit::findOrFail($this->priceUnitId);
        if (in_array($unit->status, ['booked', 'sold'], true)) {
            $this->addError('priceAmount', 'Booked/sold unit pricing is locked; booking snapshots must not change.');
            return;
        }
        $pv = new UnitPriceVersion([
            'unit_id' => $unit->id,
            'base_amount_paise' => $paise,
            'effective_at' => now(),
            'source' => 'manual',
            'actor_membership_id' => app(TenantContext::class)->membership()?->id,
        ]);
        $pv->tenant_id = $this->tenantId();
        $pv->save();
        app(AuditService::class)->record('project.price.version', 'unit', $unit->id, ['amount_paise' => $paise]);
        $this->reset(['showPriceModal', 'priceAmount', 'priceUnitId']);
    }

    public function archive(): void
    {
        abort_unless($this->canManage(), 403);
        $project = $this->project();
        $project->forceFill(['status' => 'archived'])->save();
        app(AuditService::class)->record('project.archive', 'project', $project->id);
        $this->redirectRoute('projects.index');
    }

    public function activate(): void
    {
        abort_unless($this->canManage(), 403);
        $project = $this->project();
        $project->forceFill(['status' => 'active'])->save();
        app(AuditService::class)->record('project.activate', 'project', $project->id);
    }

    public function render()
    {
        $towers = Tower::where('project_id', $this->projectId)->withCount('units')->orderBy('sort_order')->get();
        $configurations = Configuration::where('project_id', $this->projectId)->orderBy('name')->get();
        $recentUnits = Unit::with(['configuration', 'tower', 'floor', 'currentPrice'])
            ->where('project_id', $this->projectId)->orderBy('unit_number')->limit(60)->get();
        $unitCount = Unit::where('project_id', $this->projectId)->count();

        return view('livewire.projects.show', [
            'project' => $this->project(),
            'towers' => $towers,
            'configurations' => $configurations,
            'recentUnits' => $recentUnits,
            'unitCount' => $unitCount,
            'canManage' => $this->canManage(),
        ]);
    }
}
