<?php

declare(strict_types=1);

namespace App\Livewire\Projects;

use App\Models\Project;
use App\Services\AccessService;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class Index extends Component
{
    public bool $showCreate = false;
    public string $name = '';
    public string $code = '';
    public string $city = '';
    public string $developer = '';
    public string $reraNumber = '';

    public function create(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'project.manage'), 403);
        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9-]+$/i'],
            'city' => ['nullable', 'string', 'max:100'],
            'developer' => ['nullable', 'string', 'max:150'],
            'reraNumber' => ['nullable', 'string', 'max:80'],
        ]);
        $project = new Project([
            'name' => trim($this->name),
            'code' => strtoupper(trim($this->code)),
            'slug' => \Illuminate\Support\Str::slug($this->name).'-'.strtolower($this->code),
            'city' => $this->city,
            'developer' => $this->developer,
            'rera_number' => $this->reraNumber,
            'status' => 'draft',
        ]);
        $project->tenant_id = app(TenantContext::class)->tenantId();
        $project->save();
        app(\App\Services\AuditService::class)->record('project.create', 'project', $project->id, ['name' => $project->name]);
        $this->reset(['showCreate', 'name', 'code', 'city', 'developer', 'reraNumber']);
        $this->redirectRoute('projects.show', $project->id);
    }

    public function render()
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'inventory.read'), 403);
        $projects = Project::withCount(['units', 'units as available_units' => fn ($q) => $q->where('status', 'available')])
            ->orderBy('name')->get();

        return view('livewire.projects.index', [
            'projects' => $projects,
            'canManage' => app(AccessService::class)->can(app(TenantContext::class)->membership(), 'project.manage'),
        ]);
    }
}
