<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class Index extends Component
{
    public string $companyName = '';

    public string $tagline = '';

    public string $primaryColor = '#2359C4';

    public string $timezone = 'Asia/Kolkata';

    public string $addressLine = '';

    public string $gstin = '';

    public string $reraNote = '';

    public function mount(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'settings.manage'), 403);
        $tenant = app(TenantContext::class)->tenant();
        $branding = $tenant->branding ?? [];
        $settings = $tenant->settings ?? [];
        $this->companyName = $branding['company'] ?? $tenant->name;
        $this->tagline = $branding['tagline'] ?? '';
        $this->primaryColor = $branding['primary'] ?? '#2359C4';
        $this->timezone = $tenant->timezone;
        $this->addressLine = $settings['address'] ?? '';
        $this->gstin = $settings['gstin'] ?? '';
        $this->reraNote = $settings['rera_note'] ?? '';
    }

    public function save(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'settings.manage'), 403);
        $this->validate([
            'companyName' => ['required', 'string', 'max:150'],
            'tagline' => ['nullable', 'string', 'max:150'],
            'primaryColor' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'timezone' => ['required', 'in:Asia/Kolkata,UTC'],
            'addressLine' => ['nullable', 'string', 'max:500'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'reraNote' => ['nullable', 'string', 'max:300'],
        ]);
        $tenant = app(TenantContext::class)->tenant();
        $tenant->forceFill([
            'timezone' => $this->timezone,
            'branding' => ['company' => $this->companyName, 'tagline' => $this->tagline, 'primary' => $this->primaryColor],
            'settings' => array_merge($tenant->settings ?? [], ['address' => $this->addressLine, 'gstin' => $this->gstin, 'rera_note' => $this->reraNote]),
        ])->save();
        app(AuditService::class)->record('settings.company.update', 'tenant', $tenant->id);
        session()->flash('toast', 'Company settings saved.');
    }

    public function render()
    {
        return view('livewire.settings.index');
    }
}
