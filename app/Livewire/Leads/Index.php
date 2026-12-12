<?php

declare(strict_types=1);

namespace App\Livewire\Leads;

use App\Domain\Leads\LeadIntakeService;
use App\Models\Lead;
use App\Models\Membership;
use App\Models\PipelineStage;
use App\Models\Project;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $stageFilter = '';
    public string $sourceFilter = '';
    public string $projectFilter = '';
    public string $priorityFilter = '';
    public string $ownerFilter = '';
    public string $sort = 'newest';

    public bool $showCreate = false;
    public string $name = '';
    public string $phone = '';
    public string $email = '';
    public string $projectId = '';
    public string $source = 'manual';
    public string $budgetMin = '';
    public string $budgetMax = '';
    public string $timeline = '';
    public ?string $createdMessage = null;

    public function mount(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'lead.read'), 403);
    }

    private function canWrite(): bool
    {
        return app(AccessService::class)->can(app(TenantContext::class)->membership(), 'lead.update');
    }

    public function createLead(): void
    {
        abort_unless($this->canWrite(), 403);
        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'projectId' => ['nullable', 'string'],
            'budgetMin' => ['nullable', 'regex:/^\d+$/'],
            'budgetMax' => ['nullable', 'regex:/^\d+$/'],
        ]);
        $submission = app(LeadIntakeService::class)->submit([
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email ?: null,
            'project_id' => $this->projectId ?: null,
            'source' => $this->source,
            'budget_min_paise' => $this->budgetMin !== '' ? (int) $this->budgetMin * 100 : null,
            'budget_max_paise' => $this->budgetMax !== '' ? (int) $this->budgetMax * 100 : null,
            'purchase_timeline' => $this->timeline ?: null,
        ], 'manual');

        if ($submission->resolution === 'needs_review') {
            $this->addError('phone', 'Invalid phone/email — submission preserved in review queue.');
            return;
        }
        app(AuditService::class)->record('lead.create', 'lead', $submission->lead_id);
        $this->createdMessage = $submission->resolution === 'attached'
            ? 'Exact match found — submission attached to the existing lead.'
            : 'Lead created and assigned.';
        $this->reset(['showCreate', 'name', 'phone', 'email', 'projectId', 'budgetMin', 'budgetMax', 'timeline']);
    }

    public function render()
    {
        $membership = app(TenantContext::class)->membership();
        $access = app(AccessService::class);
        $scope = $access->scopeFor($membership, 'lead.read');

        $query = Lead::with(['contact', 'project', 'owner.user', 'stage'])
            ->when($scope === 'own', fn ($q) => $q->where('owner_membership_id', $membership->id))
            ->when($this->search !== '', function ($q) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $this->search).'%';
                $q->whereHas('contact', fn ($c) => $c->where('name', 'like', $term)->orWhere('phone_e164', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($this->stageFilter, fn ($q) => $q->where('stage_id', $this->stageFilter))
            ->when($this->sourceFilter, fn ($q) => $q->where('source', $this->sourceFilter))
            ->when($this->projectFilter, fn ($q) => $q->where('project_id', $this->projectFilter))
            ->when($this->priorityFilter, fn ($q) => $q->where('priority', $this->priorityFilter))
            ->when($this->ownerFilter, fn ($q) => $q->where('owner_membership_id', $this->ownerFilter));

        match ($this->sort) {
            'score' => $query->orderByDesc('score'),
            'followup' => $query->orderByRaw('next_followup_at IS NULL, next_followup_at ASC'),
            default => $query->orderByDesc('created_at'),
        };

        return view('livewire.leads.index', [
            'leads' => $query->paginate(25),
            'stages' => PipelineStage::orderBy('sort_order')->get(),
            'projects' => Project::where('status', 'active')->orderBy('name')->get(),
            'owners' => Membership::with('user')->where('is_active', true)->get()->sortBy('user.name'),
            'canWrite' => $this->canWrite(),
        ]);
    }
}
