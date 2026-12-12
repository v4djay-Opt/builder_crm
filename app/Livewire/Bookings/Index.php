<?php

declare(strict_types=1);

namespace App\Livewire\Bookings;

use App\Models\Booking;
use App\Services\AccessService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
class Index extends Component
{
    use WithPagination;

    public string $statusFilter = '';
    public string $search = '';

    public function mount(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'booking.read'), 403);
    }

    public function render()
    {
        $membership = app(TenantContext::class)->membership();
        $scope = app(AccessService::class)->scopeFor($membership, 'booking.read');

        $bookings = Booking::with(['customer.contact', 'unit', 'project'])
            ->when($scope === 'own', fn ($q) => $q->where('created_by_membership_id', $membership->id))
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->search !== '', function ($q) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $this->search).'%';
                $q->where(fn ($w) => $w->where('booking_number', 'like', $term)
                    ->orWhereHas('customer.contact', fn ($c) => $c->where('name', 'like', $term)));
            })
            ->orderByDesc('created_at')
            ->paginate(25);

        return view('livewire.bookings.index', [
            'bookings' => $bookings,
            'canCreate' => app(AccessService::class)->can($membership, 'booking.create'),
        ]);
    }
}
