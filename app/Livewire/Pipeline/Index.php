<?php

declare(strict_types=1);

namespace App\Livewire\Pipeline;

use App\Domain\Leads\StageTransitionService;
use App\Models\Lead;
use App\Models\PipelineStage;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts::app')]
class Index extends Component
{
    public string $projectFilter = '';
    public ?string $errorMessage = null;
    public ?string $dragError = null;

    public function mount(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'lead.read'), 403);
    }

    /** Same transition service for drag/drop and keyboard — enforced server-side. */
    public function moveCard(string $leadId, string $toStageId, int $version): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'lead.update'), 403);
        $lead = Lead::findOrFail($leadId);
        try {
            app(StageTransitionService::class)->move($lead, $toStageId, $version);
            app(AuditService::class)->record('lead.stage', 'lead', $leadId, ['to' => $toStageId, 'via' => 'kanban']);
            $this->dragError = null;
        } catch (HttpException $e) {
            $this->dragError = $e->getMessage();
        }
    }

    public function render()
    {
        $membership = app(TenantContext::class)->membership();
        $access = app(AccessService::class);
        $scope = $access->scopeFor($membership, 'lead.read');

        $stages = PipelineStage::orderBy('sort_order')->get()->filter(fn ($s) => $s->system_key !== 'lost');
        $columns = [];
        foreach ($stages as $stage) {
            $query = Lead::with(['contact', 'project', 'owner.user'])
                ->where('stage_id', $stage->id)
                ->when($scope === 'own', fn ($q) => $q->where('owner_membership_id', $membership->id))
                ->when($this->projectFilter, fn ($q) => $q->where('project_id', $this->projectFilter))
                ->orderByDesc('score');
            $columns[$stage->id] = [
                'stage' => $stage,
                'count' => (clone $query)->count(),
                'leads' => $query->limit(30)->get(),
            ];
        }

        return view('livewire.pipeline.index', [
            'columns' => $columns,
            'projects' => \App\Models\Project::where('status', 'active')->orderBy('name')->get(),
            'canWrite' => $access->can($membership, 'lead.update'),
        ]);
    }
}
