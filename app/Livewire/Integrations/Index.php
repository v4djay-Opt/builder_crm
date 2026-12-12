<?php

declare(strict_types=1);

namespace App\Livewire\Integrations;

use App\Domain\Integrations\LeadImportService;
use App\Models\AutomationRule;
use App\Models\FormMapping;
use App\Models\IntegrationConnection;
use App\Models\IntegrationEvent;
use App\Models\IntegrationPage;
use App\Models\Project;
use App\Models\Team;
use App\Models\WebsiteApiKey;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Support\TenantContext;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class Index extends Component
{
    public string $tab = 'connections';
    public ?string $flashMessage = null;
    public ?string $errorMessage = null;

    public string $keyLabel = '';
    public ?string $newRawKey = null;

    public string $mappingProjectId = '';
    public string $mappingTeamId = '';

    public string $csvText = '';
    public ?array $importResult = null;

    public string $ruleName = '';
    public string $ruleTrigger = 'lead.created';
    public string $ruleAction = 'create_followup';

    public function mount(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'integration.manage'), 403);
    }

    public function createWebsiteKey(): void
    {
        $this->validate(['keyLabel' => ['required', 'string', 'min:2', 'max:80']]);
        $raw = 'wk_'.Str::random(40);
        $key = new WebsiteApiKey([
            'label' => trim($this->keyLabel),
            'key_hash' => hash('sha256', $raw),
            'key_prefix' => substr($raw, 0, 10),
        ]);
        $key->tenant_id = app(TenantContext::class)->requireTenantId();
        $key->save();
        $this->newRawKey = $raw; // shown once, never stored
        $this->reset('keyLabel');
        app(AuditService::class)->record('integration.website_key.create', 'website_api_key', $key->id);
    }

    public function revokeKey(string $id): void
    {
        WebsiteApiKey::findOrFail($id)->forceFill(['revoked_at' => now()])->save();
    }

    public function saveMapping(string $mappingId): void
    {
        $mapping = FormMapping::findOrFail($mappingId);
        $mapping->forceFill([
            'project_id' => $this->mappingProjectId ?: null,
            'team_id' => $this->mappingTeamId ?: null,
            'status' => 'active',
        ])->save();
        app(AuditService::class)->record('integration.form_mapping.update', 'form_mapping', $mapping->id);
        $this->flashMessage = 'Mapping saved.';
    }

    public function runImport(): void
    {
        try {
            $this->importResult = app(LeadImportService::class)->importCsv($this->csvText);
            $this->csvText = '';
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function createRule(): void
    {
        $this->validate(['ruleName' => ['required', 'string', 'min:3', 'max:120']]);
        $rule = new AutomationRule([
            'name' => trim($this->ruleName),
            'trigger' => $this->ruleTrigger,
            'action' => $this->ruleAction,
            'action_config' => match ($this->ruleAction) {
                'create_followup' => ['type' => 'call', 'due_in_hours' => 24],
                'mark_priority' => ['priority' => 'high'],
                'notify' => ['notify_owner' => true, 'title' => 'Automation notification'],
                default => [],
            },
        ]);
        $rule->tenant_id = app(TenantContext::class)->requireTenantId();
        $rule->save();
        $this->reset('ruleName');
        $this->flashMessage = 'Rule created.';
    }

    public function toggleRule(string $id): void
    {
        $rule = AutomationRule::findOrFail($id);
        $rule->forceFill(['enabled' => ! $rule->enabled])->save();
    }

    public function render()
    {
        return view('livewire.integrations.index', [
            'connections' => IntegrationConnection::orderBy('provider')->get(),
            'pages' => IntegrationPage::orderBy('provider')->get(),
            'mappings' => FormMapping::orderByDesc('created_at')->get(),
            'events' => IntegrationEvent::orderByDesc('created_at')->limit(30)->get(),
            'keys' => WebsiteApiKey::orderByDesc('created_at')->get(),
            'rules' => AutomationRule::orderBy('name')->get(),
            'projects' => Project::where('status', 'active')->orderBy('name')->get(),
            'teams' => Team::orderBy('name')->get(),
        ]);
    }
}
