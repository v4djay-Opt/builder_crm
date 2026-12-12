<?php

declare(strict_types=1);

namespace App\Livewire\Visits;

use App\Domain\Leads\SiteVisitService;
use App\Models\SiteVisit;
use App\Services\AccessService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts::app')]
class Index extends Component
{
    public string $view = 'upcoming';
    public ?string $errorMessage = null;
    public string $completeVisitId = '';
    public string $visitOutcome = 'interested';
    public string $visitFeedback = '';
    public bool $showComplete = false;

    public function mount(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'visit.manage'), 403);
    }

    public function startComplete(string $id): void
    {
        $this->completeVisitId = $id;
        $this->showComplete = true;
    }

    public function complete(): void
    {
        try {
            app(SiteVisitService::class)->complete(SiteVisit::findOrFail($this->completeVisitId), $this->visitOutcome, $this->visitFeedback);
            $this->reset(['showComplete', 'completeVisitId', 'visitFeedback']);
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function noShow(string $id): void
    {
        app(SiteVisitService::class)->markNoShow(SiteVisit::findOrFail($id));
    }

    public function render()
    {
        $membership = app(TenantContext::class)->membership();
        $scope = app(AccessService::class)->scopeFor($membership, 'visit.manage');

        $base = SiteVisit::with(['lead.contact', 'project', 'assignee.user'])
            ->when($scope === 'own', fn ($q) => $q->where('assignee_membership_id', $membership->id));

        $items = match ($this->view) {
            'completed' => (clone $base)->where('status', 'completed')->orderByDesc('completed_at')->limit(100)->get(),
            default => (clone $base)->whereIn('status', ['proposed', 'scheduled'])->orderBy('scheduled_at')->limit(100)->get(),
        };

        return view('livewire.visits.index', [
            'items' => $items,
            'upcomingCount' => (clone $base)->whereIn('status', ['proposed', 'scheduled'])->count(),
            'completedCount' => (clone $base)->where('status', 'completed')->count(),
        ]);
    }
}
