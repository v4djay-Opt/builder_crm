<?php

declare(strict_types=1);

namespace App\Livewire\Partners;

use App\Domain\Partners\PartnerService;
use App\Models\Partner;
use App\Models\PartnerCommission;
use App\Models\PartnerRegistration;
use App\Models\Project;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\Money;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts::app')]
class Index extends Component
{
    public ?string $errorMessage = null;
    public ?string $flashMessage = null;

    // onboarding
    public bool $showCreate = false;
    public string $companyName = '';
    public string $contactPerson = '';
    public string $phone = '';
    public string $email = '';
    public string $rera = '';
    public string $commissionKind = 'percent';
    public string $commissionValue = '';
    public array $permittedProjects = [];

    // detail
    public ?string $selectedPartner = null;

    // payout
    public bool $showPayout = false;
    public string $payoutCommissionId = '';
    public string $payoutAmount = '';
    public string $payoutReference = '';

    public function mount(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'partner.manage'), 403);
    }

    public function createPartner(): void
    {
        $this->validate([
            'companyName' => ['required', 'string', 'min:2', 'max:150'],
            'commissionValue' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
        ]);
        $value = $this->commissionKind === 'percent'
            ? (int) round(((float) $this->commissionValue) * 100)
            : Money::fromRupees($this->commissionValue);
        $partner = new Partner([
            'company_name' => trim($this->companyName),
            'contact_person' => $this->contactPerson ?: null,
            'phone_e164' => \App\Domain\Leads\PhoneNumber::normalize($this->phone),
            'email' => $this->email ?: null,
            'rera_number' => $this->rera ?: null,
            'status' => 'active',
            'commission_kind' => $this->commissionKind,
            'commission_value' => $value,
            'commission_base' => 'agreed',
            'project_ids' => $this->permittedProjects ?: null,
        ]);
        $partner->tenant_id = app(TenantContext::class)->requireTenantId();
        $partner->save();
        app(AuditService::class)->record('partner.create', 'partner', $partner->id);
        $this->reset(['showCreate', 'companyName', 'contactPerson', 'phone', 'email', 'rera', 'commissionValue', 'permittedProjects']);
        $this->flashMessage = 'Partner onboarded.';
    }

    public function reviewRegistration(string $registrationId, bool $accept): void
    {
        try {
            app(PartnerService::class)->reviewConflict(PartnerRegistration::findOrFail($registrationId), $accept, app(TenantContext::class)->membership()->id);
            $this->flashMessage = $accept ? 'Registration accepted.' : 'Registration rejected.';
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function markEligible(string $commissionId): void
    {
        try {
            app(PartnerService::class)->markEligible(PartnerCommission::findOrFail($commissionId));
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function approveCommission(string $commissionId): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'partner.commission.approve'), 403);
        try {
            app(PartnerService::class)->approve(PartnerCommission::findOrFail($commissionId), app(TenantContext::class)->membership()->id);
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function startPayout(string $commissionId): void
    {
        $this->payoutCommissionId = $commissionId;
        $this->showPayout = true;
    }

    public function postPayout(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'partner.payout.post'), 403);
        $this->validate([
            'payoutAmount' => ['required', 'regex:/^\d+(\.\d{1,2})?$/'],
            'payoutReference' => ['required', 'string', 'min:3'],
        ]);
        try {
            app(PartnerService::class)->postPayout(
                PartnerCommission::findOrFail($this->payoutCommissionId),
                Money::fromRupees($this->payoutAmount),
                $this->payoutReference,
                now()->toDateString(),
                app(TenantContext::class)->membership()->id
            );
            $this->reset(['showPayout', 'payoutAmount', 'payoutReference', 'payoutCommissionId']);
            $this->flashMessage = 'Payout recorded.';
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.partners.index', [
            'partners' => Partner::withCount(['registrations', 'commissions'])->orderBy('company_name')->get(),
            'pendingReviews' => PartnerRegistration::with(['partner', 'project'])->whereIn('status', ['conflict_review', 'pending'])->orderByDesc('created_at')->get(),
            'commissions' => PartnerCommission::with(['partner', 'booking.customer.contact'])->orderByDesc('created_at')->limit(30)->get(),
            'projects' => Project::where('status', 'active')->orderBy('name')->get(),
            'selected' => $this->selectedPartner ? Partner::with(['registrations.lead.contact', 'commissions.booking', 'payouts'])->find($this->selectedPartner) : null,
        ]);
    }
}
