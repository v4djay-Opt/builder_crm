<?php

declare(strict_types=1);

namespace App\Livewire\Customers;

use App\Models\Customer;
use App\Services\AccessService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'customer.read'), 403);
    }

    public function render()
    {
        $customers = Customer::with(['contact', 'bookings.unit'])
            ->withCount('bookings')
            ->when($this->search !== '', function ($q) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $this->search).'%';
                $q->whereHas('contact', fn ($c) => $c->where('name', 'like', $term)->orWhere('phone_e164', 'like', $term));
            })
            ->orderByDesc('created_at')
            ->paginate(25);

        return view('livewire.customers.index', ['customers' => $customers]);
    }
}
