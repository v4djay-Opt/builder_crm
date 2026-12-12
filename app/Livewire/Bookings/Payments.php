<?php

declare(strict_types=1);

namespace App\Livewire\Bookings;

use App\Domain\Payments\LedgerService;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\Money;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts::app')]
class Payments extends Component
{
    public string $bookingId = '';
    public ?string $errorMessage = null;
    public ?string $flashMessage = null;

    // post payment form
    public bool $showPost = false;
    public string $amount = '';
    public string $method = 'bank_transfer';
    public string $paymentDate = '';
    public string $reference = '';
    public string $remarks = '';
    public array $allocations = [];
    public string $allocMode = 'auto'; // auto manual

    // reversal
    public string $reversePaymentId = '';
    public string $reverseReason = '';
    public bool $showReverse = false;

    // demand
    public bool $showDemand = false;
    public string $demandInstalmentId = '';
    public string $demandAmount = '';
    public string $demandDueDate = '';

    public function mount(string $bookingId): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'payment.read'), 403);
        $this->bookingId = $bookingId;
        $this->paymentDate = now()->toDateString();
    }

    private function booking(): Booking
    {
        return Booking::with(['customer.contact', 'unit', 'project', 'instalments'])->findOrFail($this->bookingId);
    }

    public function openPost(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'payment.post'), 403);
        $this->showPost = true;
        $this->allocMode = 'auto';
    }

    public function updatedAmount(): void
    {
        // recalc preview
    }

    public function previewAllocations(): array
    {
        $paise = (int) round(((float) $this->amount) * 100);
        if ($paise <= 0) {
            return [];
        }

        return app(LedgerService::class)->defaultAllocations($this->booking(), $paise);
    }

    public function postPayment(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'payment.post'), 403);
        $this->validate([
            'amount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/', 'min:1'],
            'paymentDate' => ['required', 'date'],
        ]);
        try {
            $data = [
                'amount_paise' => Money::fromRupees($this->amount),
                'method' => $this->method,
                'payment_date' => $this->paymentDate,
                'reference' => $this->reference ?: null,
                'remarks' => $this->remarks ?: null,
            ];
            if ($this->allocMode === 'manual' && $this->allocations) {
                $rows = [];
                foreach ($this->allocations as $instId => $amt) {
                    if ($amt !== '' && (float) $amt > 0) {
                        $rows[] = ['instalment_id' => $instId === 'credit' ? null : $instId, 'amount_paise' => Money::fromRupees($amt)];
                    }
                }
                $data['allocations'] = $rows;
            }
            app(LedgerService::class)->postPayment($this->booking(), $data, app(TenantContext::class)->membership()->id);
            $this->reset(['showPost', 'amount', 'reference', 'remarks', 'allocations']);
            $this->flashMessage = 'Payment posted and receipt issued.';
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function startReverse(string $paymentId): void
    {
        $this->reversePaymentId = $paymentId;
        $this->showReverse = true;
    }

    public function requestReversal(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'payment.reverse'), 403);
        $this->validate(['reverseReason' => ['required', 'string', 'min:3']]);
        try {
            app(LedgerService::class)->requestReversal(Payment::findOrFail($this->reversePaymentId), $this->reverseReason, app(TenantContext::class)->membership()->id);
            $this->reset(['showReverse', 'reverseReason', 'reversePaymentId']);
            $this->flashMessage = 'Reversal requested — needs approval from a different user.';
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function approveReversal(string $paymentId): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'payment.approve'), 403);
        try {
            app(LedgerService::class)->approveReversal(Payment::findOrFail($paymentId), app(TenantContext::class)->membership()->id);
            $this->flashMessage = 'Reversal approved — compensating entry posted.';
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function issueDemand(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'payment.post'), 403);
        $this->validate([
            'demandAmount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'demandDueDate' => ['required', 'date'],
        ]);
        try {
            app(LedgerService::class)->issueDemand(
                $this->booking(),
                $this->demandInstalmentId ?: null,
                Money::fromRupees($this->demandAmount),
                $this->demandDueDate,
                app(TenantContext::class)->membership()->id
            );
            $this->reset(['showDemand', 'demandAmount', 'demandInstalmentId']);
            $this->flashMessage = 'Demand issued.';
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render()
    {
        $booking = $this->booking();
        $membership = app(TenantContext::class)->membership();
        $access = app(AccessService::class);

        return view('livewire.bookings.payments', [
            'booking' => $booking,
            'position' => app(LedgerService::class)->position($booking),
            'payments' => Payment::with(['allocations', 'receipt', 'postedBy.user'])->where('booking_id', $booking->id)->orderByDesc('created_at')->get(),
            'demands' => \App\Models\Demand::where('booking_id', $booking->id)->orderByDesc('created_at')->get(),
            'preview' => $this->allocMode === 'auto' ? $this->previewAllocations() : [],
            'canPost' => $access->can($membership, 'payment.post'),
            'canReverse' => $access->can($membership, 'payment.reverse'),
            'canApprove' => $access->can($membership, 'payment.approve'),
        ]);
    }
}
