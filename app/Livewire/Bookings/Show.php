<?php

declare(strict_types=1);

namespace App\Livewire\Bookings;

use App\Domain\Bookings\BookingService;
use App\Models\Booking;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts::app')]
class Show extends Component
{
    public string $bookingId = '';
    public ?string $errorMessage = null;
    public ?string $flashMessage = null;

    public bool $showReject = false;
    public string $rejectReason = '';
    public bool $showCancelRequest = false;
    public string $cancelReason = '';

    public function mount(string $bookingId): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'booking.read'), 403);
        $this->bookingId = $bookingId;
    }

    private function booking(): Booking
    {
        return Booking::with(['customer.contact', 'unit.tower', 'unit.configuration', 'project', 'instalments', 'approvals', 'lead'])->findOrFail($this->bookingId);
    }

    private function membershipId(): string
    {
        return app(TenantContext::class)->membership()->id;
    }

    private function run(string $action): void
    {
        try {
            $service = app(BookingService::class);
            $booking = $this->booking();
            match ($action) {
                'submit' => $service->submitForApproval($booking, $this->membershipId()),
                'approve' => $service->approve($booking, $this->membershipId()),
                'reject' => $service->reject($booking, $this->membershipId(), $this->rejectReason),
                'requestCancel' => $service->requestCancellation($booking, $this->membershipId(), $this->cancelReason),
                'approveCancel' => $service->approveCancellation($booking, $this->membershipId()),
                default => null,
            };
            app(AuditService::class)->record('booking.'.$action, 'booking', $this->bookingId);
            $this->flashMessage = 'Action completed.';
            $this->errorMessage = null;
            $this->reset(['showReject', 'rejectReason', 'showCancelRequest', 'cancelReason']);
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function submitDraft(): void { $this->run('submit'); }
    public function approve(): void { $this->run('approve'); }
    public function reject(): void
    {
        $this->validate(['rejectReason' => ['required', 'string', 'min:3']]);
        $this->run('reject');
    }
    public function requestCancellation(): void
    {
        $this->validate(['cancelReason' => ['required', 'string', 'min:3']]);
        $this->run('requestCancel');
    }
    public function approveCancellation(): void { $this->run('approveCancel'); }

    public function render()
    {
        $membership = app(TenantContext::class)->membership();
        $access = app(AccessService::class);

        return view('livewire.bookings.show', [
            'booking' => $this->booking(),
            'canApprove' => $access->can($membership, 'booking.approve'),
            'canCreate' => $access->can($membership, 'booking.create'),
        ]);
    }
}
