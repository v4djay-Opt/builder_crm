<?php

declare(strict_types=1);

namespace App\Livewire\Followups;

use App\Domain\Leads\FollowUpService;
use App\Models\FollowUp;
use App\Services\AccessService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts::app')]
class Index extends Component
{
    public string $view = 'upcoming'; // upcoming overdue completed
    public ?string $errorMessage = null;

    public string $completeFuId = '';
    public string $fuOutcome = 'contacted';
    public string $fuRemarks = '';
    public bool $fuShowComplete = false;
    public string $rescheduleFuId = '';
    public string $rescheduleAt = '';
    public bool $showReschedule = false;

    public function mount(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'followup.manage'), 403);
    }

    public function startComplete(string $id): void
    {
        $this->completeFuId = $id;
        $this->fuShowComplete = true;
    }

    public function complete(): void
    {
        try {
            app(FollowUpService::class)->complete(FollowUp::findOrFail($this->completeFuId), $this->fuOutcome, $this->fuRemarks ?: null);
            $this->reset(['fuShowComplete', 'completeFuId', 'fuRemarks']);
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function startReschedule(string $id): void
    {
        $this->rescheduleFuId = $id;
        $this->showReschedule = true;
    }

    public function reschedule(): void
    {
        $this->validate(['rescheduleAt' => ['required', 'date']]);
        try {
            app(FollowUpService::class)->reschedule(FollowUp::findOrFail($this->rescheduleFuId), \Carbon\Carbon::parse($this->rescheduleAt));
            $this->reset(['showReschedule', 'rescheduleFuId', 'rescheduleAt']);
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render()
    {
        $membership = app(TenantContext::class)->membership();
        $scope = app(AccessService::class)->scopeFor($membership, 'followup.manage');

        $base = FollowUp::with(['lead.contact', 'assignee.user'])
            ->when($scope === 'own', fn ($q) => $q->where('assignee_membership_id', $membership->id));

        $items = match ($this->view) {
            'overdue' => (clone $base)->where('status', 'pending')->where('due_at', '<', now())->orderBy('due_at')->limit(100)->get(),
            'completed' => (clone $base)->where('status', 'completed')->orderByDesc('completed_at')->limit(100)->get(),
            default => (clone $base)->where('status', 'pending')->where('due_at', '>=', now())->orderBy('due_at')->limit(100)->get(),
        };

        $counts = [
            'overdue' => (clone $base)->where('status', 'pending')->where('due_at', '<', now())->count(),
            'today' => (clone $base)->where('status', 'pending')->whereBetween('due_at', [now()->startOfDay(), now()->endOfDay()])->count(),
        ];

        return view('livewire.followups.index', ['items' => $items, 'counts' => $counts]);
    }
}
