<?php

declare(strict_types=1);

namespace App\Livewire\Bookings;

use App\Domain\Bookings\BookingService;
use App\Models\Lead;
use App\Models\PaymentPlanTemplate;
use App\Models\Project;
use App\Models\Unit;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\Money;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Layout('layouts::app')]
class Create extends Component
{
    public int $step = 1;
    public ?string $errorMessage = null;

    // step 1: lead/customer
    public string $leadSearch = '';
    public string $leadId = '';

    // step 2: unit
    public string $projectId = '';
    public string $unitId = '';

    // step 3: commercial
    public string $discount = '0';
    public string $discountReason = '';
    public string $planTemplateId = '';

    public ?string $idempotencyKey = null;

    public function mount(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'booking.create'), 403);
        $this->idempotencyKey = (string) \Illuminate\Support\Str::uuid();
    }

    public function selectLead(string $id): void
    {
        $this->leadId = $id;
    }

    public function selectUnit(string $id): void
    {
        $this->unitId = $id;
    }

    public function next(): void
    {
        if ($this->step === 1 && ! $this->leadId) {
            $this->errorMessage = 'Choose a lead first.';
            return;
        }
        if ($this->step === 2 && ! $this->unitId) {
            $this->errorMessage = 'Choose a unit.';
            return;
        }
        $this->errorMessage = null;
        $this->step = min(4, $this->step + 1);
    }

    public function back(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    public function quotePreview(): ?array
    {
        if (! $this->unitId) {
            return null;
        }
        $unit = Unit::with('currentPrice')->find($this->unitId);
        if (! $unit) {
            return null;
        }
        try {
            return app(BookingService::class)->quote($unit, (int) round(((float) $this->discount) * 100));
        } catch (HttpException) {
            return null;
        }
    }

    public function submit(): void
    {
        $this->validate([
            'discount' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
        ]);
        try {
            $lead = Lead::findOrFail($this->leadId);
            $template = $this->planTemplateId ? PaymentPlanTemplate::with('items')->find($this->planTemplateId) : null;

            $booking = app(BookingService::class)->createDraft([
                'unit_id' => $this->unitId,
                'lead_id' => $lead->id,
                'contact_id' => $lead->contact_id,
                'discount_paise' => (int) round(((float) $this->discount) * 100),
                'discount_reason' => $this->discountReason ?: null,
                'plan_template_id' => $template?->id,
                'idempotency_key' => $this->idempotencyKey,
            ], app(TenantContext::class)->membership()->id);

            // freeze plan snapshot into booking at creation
            if ($template) {
                $booking->forceFill(['plan_snapshot' => [
                    'template_id' => $template->id,
                    'name' => $template->name,
                    'version' => $template->version,
                    'items' => $template->items->map(fn ($i) => [
                        'label' => $i->label, 'kind' => $i->kind, 'value' => (int) $i->value,
                        'due_rule' => $i->due_rule, 'due_days' => $i->due_days,
                        'milestone_key' => $i->milestone_key, 'sort_order' => $i->sort_order,
                    ])->all(),
                ]])->save();
            }

            app(BookingService::class)->submitForApproval($booking, app(TenantContext::class)->membership()->id);
            app(AuditService::class)->record('booking.submit', 'booking', $booking->id);
            $this->redirectRoute('bookings.show', $booking->id);
        } catch (HttpException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render()
    {
        $leadResults = $this->leadSearch !== ''
            ? Lead::with('contact')->whereIn('status', ['open', 'unassigned'])
                ->whereHas('contact', fn ($c) => $c->where('name', 'like', '%'.str_replace(['%', '_'], '', $this->leadSearch).'%'))
                ->limit(8)->get()
            : collect();

        $units = $this->projectId
            ? Unit::with(['configuration', 'currentPrice', 'tower'])->where('project_id', $this->projectId)->where('status', 'available')->orderBy('unit_number')->limit(100)->get()
            : collect();

        $lead = $this->leadId ? Lead::with('contact')->find($this->leadId) : null;
        $unit = $this->unitId ? Unit::with(['configuration', 'tower', 'floor', 'currentPrice'])->find($this->unitId) : null;

        return view('livewire.bookings.create', [
            'leadResults' => $leadResults,
            'lead' => $lead,
            'unit' => $unit,
            'projects' => Project::where('status', 'active')->orderBy('name')->get(),
            'units' => $units,
            'templates' => PaymentPlanTemplate::with('items')->where('active', true)->get(),
            'quote' => $this->quotePreview(),
        ]);
    }
}
