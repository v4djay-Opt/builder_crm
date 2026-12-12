<?php

declare(strict_types=1);

namespace App\Livewire\Inventory;

use App\Domain\Inventory\InventoryService;
use App\Models\Configuration;
use App\Models\Floor;
use App\Models\Project;
use App\Models\Tower;
use App\Models\Unit;
use App\Services\AccessService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts::app')]
class Index extends Component
{
    public ?string $projectId = null;
    public ?string $towerId = null;
    public ?string $floorId = null;
    public string $configFilter = '';
    public string $statusFilter = '';
    public ?string $selectedUnit = null;
    public bool $confirmHold = false;
    public string $holdUnitId = '';
    public int $holdMinutes = 30;
    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->projectId = session('project_filter') ?: Project::where('status', 'active')->orderBy('name')->value('id');
    }

    private function membership()
    {
        return app(TenantContext::class)->membership();
    }

    private function visibleProjectIds()
    {
        $access = app(AccessService::class);
        $membership = $this->membership();
        $scope = $access->scopeFor($membership, 'inventory.read');
        abort_unless($scope, 403);
        if ($scope === 'tenant') {
            return null; // all
        }

        return $access->projectIds($membership);
    }

    public function selectUnit(string $unitId): void
    {
        $this->selectedUnit = $unitId;
        $this->errorMessage = null;
    }

    public function closeUnit(): void
    {
        $this->selectedUnit = null;
        $this->errorMessage = null;
    }

    public function startHold(string $unitId): void
    {
        abort_unless(app(AccessService::class)->can($this->membership(), 'inventory.hold'), 403);
        $this->holdUnitId = $unitId;
        $this->confirmHold = true;
    }

    public function confirmHoldNow(): void
    {
        abort_unless(app(AccessService::class)->can($this->membership(), 'inventory.hold'), 403);
        try {
            app(InventoryService::class)->hold($this->holdUnitId, null, null, $this->holdMinutes);
            app(\App\Services\AuditService::class)->record('inventory.hold', 'unit', $this->holdUnitId, ['minutes' => $this->holdMinutes]);
            $this->confirmHold = false;
            $this->selectedUnit = $this->holdUnitId;
        } catch (HttpException $e) {
            $this->confirmHold = false;
            $this->errorMessage = $e->getMessage();
        }
    }

    public function releaseUnit(string $unitId): void
    {
        abort_unless(app(AccessService::class)->can($this->membership(), 'inventory.hold'), 403);
        try {
            app(InventoryService::class)->release($unitId);
            app(\App\Services\AuditService::class)->record('inventory.release', 'unit', $unitId);
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function blockUnit(string $unitId): void
    {
        abort_unless(app(AccessService::class)->can($this->membership(), 'inventory.manage'), 403);
        try {
            app(InventoryService::class)->block($unitId, 'manual block');
            app(\App\Services\AuditService::class)->record('inventory.block', 'unit', $unitId);
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function unblockUnit(string $unitId): void
    {
        abort_unless(app(AccessService::class)->can($this->membership(), 'inventory.manage'), 403);
        try {
            app(InventoryService::class)->unblock($unitId, 'manual unblock');
            app(\App\Services\AuditService::class)->record('inventory.unblock', 'unit', $unitId);
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render()
    {
        $access = app(AccessService::class);
        abort_unless($access->can($this->membership(), 'inventory.read'), 403);

        $projectScope = $this->visibleProjectIds();
        $projects = Project::where('status', '!=', 'archived')
            ->when($projectScope !== null, fn ($q) => $q->whereIn('id', $projectScope))
            ->orderBy('name')->get();

        if (! $this->projectId || ($projectScope !== null && ! $projectScope->contains($this->projectId))) {
            $this->projectId = $projects->first()?->id;
        }

        $project = $this->projectId ? Project::find($this->projectId) : null;
        $towers = $project ? Tower::where('project_id', $project->id)->orderBy('sort_order')->get() : collect();
        $floors = $this->towerId ? Floor::where('tower_id', $this->towerId)->orderByDesc('level_number')->get() : collect();
        $configurations = $project ? Configuration::where('project_id', $project->id)->orderBy('name')->get() : collect();

        $units = collect();
        $counts = ['available' => 0, 'hold' => 0, 'blocked' => 0, 'booked' => 0, 'sold' => 0];
        $totalUnits = 0;
        $statusValues = array_fill_keys(array_keys($counts), 0);

        if ($project) {
            $baseQuery = Unit::with(['configuration', 'floor', 'currentPrice'])->where('project_id', $project->id);
            foreach ((clone $baseQuery)->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status') as $status => $c) {
                $counts[$status] = $c;
            }
            $totalUnits = array_sum($counts);

            // inventory value by status (current listed price sum)
            foreach (Unit::where('project_id', $project->id)->with('currentPrice')->get() as $u) {
                $statusValues[$u->status] += $u->currentPrice?->totalPaise() ?? 0;
            }

            $units = $baseQuery
                ->when($this->towerId, fn ($q) => $q->where('tower_id', $this->towerId))
                ->when($this->floorId, fn ($q) => $q->where('floor_id', $this->floorId))
                ->when($this->configFilter, fn ($q) => $q->where('configuration_id', $this->configFilter))
                ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
                ->orderBy('unit_number')
                ->limit(500)
                ->get();
        }

        $unit = $this->selectedUnit ? Unit::with(['configuration', 'tower', 'floor', 'priceVersions' => fn ($q) => $q->orderByDesc('effective_at')->limit(10)])->find($this->selectedUnit) : null;
        $activeHold = null;
        if ($unit && $unit->status === 'hold') {
            $activeHold = \App\Models\UnitHold::where('unit_id', $unit->id)->where('status', 'active')->latest()->first();
        }

        return view('livewire.inventory.index', [
            'projects' => $projects,
            'project' => $project,
            'towers' => $towers,
            'floors' => $floors,
            'configurations' => $configurations,
            'units' => $units,
            'counts' => $counts,
            'totalUnits' => $totalUnits,
            'statusValues' => $statusValues,
            'unit' => $unit,
            'activeHold' => $activeHold,
            'canHold' => $access->can($this->membership(), 'inventory.hold'),
            'canManage' => $access->can($this->membership(), 'inventory.manage'),
        ]);
    }
}
