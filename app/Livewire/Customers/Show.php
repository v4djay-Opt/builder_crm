<?php

declare(strict_types=1);

namespace App\Livewire\Customers;

use App\Models\Customer;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class Show extends Component
{
    public string $customerId = '';

    // restricted KYC metadata — last-4 references only, never full document numbers
    public string $panLast4 = '';
    public string $aadhaarLast4 = '';
    public string $address = '';

    public function mount(string $customerId): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'customer.read'), 403);
        $this->customerId = $customerId;
    }

    private function customer(): Customer
    {
        return Customer::with(['contact', 'bookings.unit', 'bookings.project', 'coApplicants', 'owner.user'])->findOrFail($this->customerId);
    }

    public function saveKyc(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'customer.update'), 403);
        $this->validate([
            'panLast4' => ['nullable', 'regex:/^[A-Z0-9]{4}$/i'],
            'aadhaarLast4' => ['nullable', 'regex:/^\d{4}$/'],
        ]);
        $customer = $this->customer();
        $meta = array_filter([
            'pan_last4' => strtoupper($this->panLast4) ?: ($customer->kyc_meta['pan_last4'] ?? null),
            'aadhaar_last4' => $this->aadhaarLast4 ?: ($customer->kyc_meta['aadhaar_last4'] ?? null),
        ]);
        $status = count($meta) >= 2 ? 'verified' : (count($meta) === 1 ? 'partial' : 'pending');
        $customer->forceFill([
            'kyc_meta' => $meta,
            'kyc_status' => $status,
            'address' => $this->address ?: $customer->address,
        ])->save();
        app(AuditService::class)->record('customer.kyc', 'customer', $customer->id, ['status' => $status]);
        $this->reset(['panLast4', 'aadhaarLast4']);
    }

    public function render()
    {
        return view('livewire.customers.show', [
            'customer' => $this->customer(),
            'canWrite' => app(AccessService::class)->can(app(TenantContext::class)->membership(), 'customer.update'),
        ]);
    }
}
