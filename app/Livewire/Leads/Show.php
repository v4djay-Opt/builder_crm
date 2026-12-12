<?php

declare(strict_types=1);

namespace App\Livewire\Leads;

use App\Domain\Leads\FollowUpService;
use App\Domain\Leads\SiteVisitService;
use App\Domain\Leads\StageTransitionService;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Membership;
use App\Models\PipelineStage;
use App\Models\Project;
use App\Models\SiteVisit;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts::app')]
class Show extends Component
{
    public string $leadId = '';
    public ?string $errorMessage = null;

    // stage panel
    public string $moveStageId = '';
    public string $lostReason = '';
    public bool $showReopen = false;
    public string $reopenReason = '';

    // note
    public string $noteText = '';

    // follow-up form
    public string $fuType = 'call';
    public string $fuDueAt = '';
    public string $fuNote = '';

    // visit form
    public string $visitAt = '';
    public string $visitProject = '';
    public string $visitPoint = '';

    // complete follow-up
    public string $completeFuId = '';
    public string $fuOutcome = 'contacted';
    public string $fuRemarks = '';
    public bool $fuShowComplete = false;

    // visit completion
    public string $completeVisitId = '';
    public string $visitOutcome = 'interested';
    public string $visitFeedback = '';
    public bool $visitShowComplete = false;

    // reassign
    public string $newOwnerId = '';
    public string $reassignReason = '';

    public function mount(string $leadId): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'lead.read'), 403);
        $this->leadId = $leadId;
    }

    private function lead(): Lead
    {
        return Lead::with(['contact', 'project', 'stage', 'owner.user'])->findOrFail($this->leadId);
    }

    private function canWrite(): bool
    {
        return app(AccessService::class)->can(app(TenantContext::class)->membership(), 'lead.update');
    }

    public function moveStage(): void
    {
        abort_unless($this->canWrite(), 403);
        try {
            app(StageTransitionService::class)->move($this->lead(), $this->moveStageId, $this->lead()->version, $this->lostReason ?: null);
            app(AuditService::class)->record('lead.stage', 'lead', $this->leadId, ['to' => $this->moveStageId]);
            $this->reset(['moveStageId', 'lostReason']);
            $this->errorMessage = null;
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function reopen(): void
    {
        abort_unless($this->canWrite(), 403);
        try {
            app(StageTransitionService::class)->reopen($this->lead(), $this->lead()->version, $this->reopenReason);
            $this->reset(['showReopen', 'reopenReason']);
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function addNote(): void
    {
        abort_unless($this->canWrite(), 403);
        $this->validate(['noteText' => ['required', 'string', 'min:2', 'max:2000']]);
        \App\Domain\Leads\LeadActivityService::record($this->leadId, 'note', ['text' => $this->noteText]);
        $this->reset('noteText');
    }

    public function createFollowUp(): void
    {
        abort_unless($this->canWrite(), 403);
        $this->validate(['fuDueAt' => ['required', 'date']]);
        $membership = app(TenantContext::class)->membership();
        app(FollowUpService::class)->create($this->leadId, null, $this->fuType, \Carbon\Carbon::parse($this->fuDueAt), $membership->id, $this->fuNote ?: null);
        $this->reset(['fuDueAt', 'fuNote']);
    }

    public function startCompleteFu(string $fuId): void
    {
        $this->completeFuId = $fuId;
        $this->fuShowComplete = true;
    }

    public function completeFollowUp(): void
    {
        abort_unless($this->canWrite(), 403);
        $fu = FollowUp::findOrFail($this->completeFuId);
        try {
            app(FollowUpService::class)->complete($fu, $this->fuOutcome, $this->fuRemarks ?: null);
            $this->reset(['fuShowComplete', 'completeFuId', 'fuRemarks']);
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function scheduleVisit(): void
    {
        abort_unless($this->canWrite(), 403);
        $this->validate(['visitAt' => ['required', 'date'], 'visitProject' => ['required', 'string']]);
        $membership = app(TenantContext::class)->membership();
        app(SiteVisitService::class)->schedule($this->leadId, $this->visitProject, $membership->id, \Carbon\Carbon::parse($this->visitAt), $this->visitPoint ?: null);
        $this->reset(['visitAt', 'visitPoint']);
    }

    public function startCompleteVisit(string $visitId): void
    {
        $this->completeVisitId = $visitId;
        $this->visitShowComplete = true;
    }

    public function completeVisitNow(): void
    {
        abort_unless($this->canWrite(), 403);
        try {
            app(SiteVisitService::class)->complete(SiteVisit::findOrFail($this->completeVisitId), $this->visitOutcome, $this->visitFeedback);
            $this->reset(['visitShowComplete', 'completeVisitId', 'visitFeedback']);
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function reassign(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'lead.assign'), 403);
        $this->validate(['newOwnerId' => ['required', 'string'], 'reassignReason' => ['required', 'string', 'min:3']]);
        $owner = Membership::where('is_active', true)->findOrFail($this->newOwnerId);
        app(\App\Domain\Leads\AssignmentService::class)->reassign($this->lead(), $owner, $this->reassignReason);
        app(AuditService::class)->record('lead.reassign', 'lead', $this->leadId, ['to' => $owner->id]);
        $this->reset(['newOwnerId', 'reassignReason']);
    }

    public function render()
    {
        $lead = $this->lead();
        $membership = app(TenantContext::class)->membership();

        return view('livewire.leads.show', [
            'lead' => $lead,
            'stages' => PipelineStage::orderBy('sort_order')->get(),
            'activities' => $lead->activities()->with([])->get(),
            'followUps' => FollowUp::where('lead_id', $lead->id)->orderByDesc('due_at')->limit(20)->get(),
            'visits' => SiteVisit::where('lead_id', $lead->id)->orderByDesc('scheduled_at')->get(),
            'projects' => Project::where('status', 'active')->orderBy('name')->get(),
            'owners' => Membership::with('user')->where('is_active', true)->get(),
            'canWrite' => $this->canWrite(),
            'canAssign' => app(AccessService::class)->can($membership, 'lead.assign'),
        ]);
    }
}
