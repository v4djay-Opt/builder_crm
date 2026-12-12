<?php

declare(strict_types=1);

namespace App\Livewire\PostSales;

use App\Domain\PostSales\PostSalesService;
use App\Models\AgreementTracker;
use App\Models\Booking;
use App\Models\ConstructionMilestone;
use App\Models\PossessionChecklist;
use App\Models\ServiceRequest;
use App\Services\AccessService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts::app')]
class Index extends Component
{
    public string $tab = 'requests';
    public ?string $errorMessage = null;
    public ?string $flashMessage = null;

    // new service request
    public bool $showCreateRequest = false;
    public string $requestType = 'complaint';
    public string $requestSubject = '';
    public string $requestBookingId = '';
    public string $requestPriority = 'medium';

    // possession
    public string $handoverNote = '';
    public string $handoverException = '';
    public ?string $handoverChecklistId = null;

    public function mount(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'postsales.manage'), 403);
    }

    public function createRequest(): void
    {
        $this->validate(['requestSubject' => ['required', 'string', 'min:3']]);
        $booking = Booking::findOrFail($this->requestBookingId);
        app(PostSalesService::class)->createRequest([
            'type' => $this->requestType,
            'subject' => $this->requestSubject,
            'booking_id' => $booking->id,
            'customer_id' => $booking->customer_id,
            'priority' => $this->requestPriority,
        ], app(TenantContext::class)->membership()->id);
        $this->reset(['showCreateRequest', 'requestSubject']);
        $this->flashMessage = 'Service request created.';
    }

    public function transitionRequest(string $id, string $status): void
    {
        try {
            app(PostSalesService::class)->transitionRequest(ServiceRequest::findOrFail($id), $status, app(TenantContext::class)->membership()->id);
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function updateMilestone(string $id, int $progress, string $status): void
    {
        app(PostSalesService::class)->updateMilestone(ConstructionMilestone::findOrFail($id), ['progress_percent' => $progress, 'status' => $status], app(TenantContext::class)->membership()->id);
    }

    public function approveMilestone(string $id): void
    {
        $count = app(PostSalesService::class)->approveMilestone(ConstructionMilestone::findOrFail($id), app(TenantContext::class)->membership()->id);
        $this->flashMessage = "Milestone approved — {$count} instalment(s) released.";
    }

    public function advanceAgreement(string $id): void
    {
        $tracker = AgreementTracker::findOrFail($id);
        $order = ['not_started', 'requested', 'prepared', 'signed', 'verified'];
        $next = $order[array_search($tracker->status, $order, true) + 1] ?? null;
        if ($next) {
            app(PostSalesService::class)->transitionAgreement($tracker, $next, app(TenantContext::class)->membership()->id);
        }
    }

    public function toggleChecklistItem(string $checklistId, string $field): void
    {
        if (! in_array($field, ['inspection_done', 'documents_complete'], true)) {
            return;
        }
        $checklist = PossessionChecklist::findOrFail($checklistId);
        $checklist->forceFill([$field => ! $checklist->{$field}])->save();
    }

    public function confirmHandover(string $checklistId): void
    {
        $this->handoverChecklistId = $checklistId;
    }

    public function handover(): void
    {
        try {
            app(PostSalesService::class)->handover(
                PossessionChecklist::findOrFail($this->handoverChecklistId),
                app(TenantContext::class)->membership()->id,
                $this->handoverNote ?: null,
                $this->handoverException ?: null
            );
            $this->reset(['handoverChecklistId', 'handoverNote', 'handoverException']);
            $this->flashMessage = 'Possession handed over.';
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
            $this->handoverChecklistId = null;
        }
    }

    public function render()
    {
        $checklists = PossessionChecklist::with('booking.customer.contact', 'booking.unit')->get();
        foreach ($checklists as $c) {
            app(PostSalesService::class)->syncChecklist($c);
        }

        return view('livewire.postsales.index', [
            'requests' => ServiceRequest::with(['customer.contact', 'booking'])->orderByDesc('created_at')->limit(50)->get(),
            'milestones' => ConstructionMilestone::with('project')->orderBy('planned_date')->get(),
            'agreements' => AgreementTracker::with('booking.customer.contact')->get(),
            'checklists' => $checklists->map->refresh(),
            'bookings' => Booking::with('customer.contact')->whereIn('status', ['booked', 'completed'])->orderByDesc('created_at')->get(),
        ]);
    }
}
