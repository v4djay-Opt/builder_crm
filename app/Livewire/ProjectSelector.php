<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Project;
use App\Support\TenantContext;
use Livewire\Component;

/**
 * Global project filter. Empty until projects exist; persists selection in session.
 * Authorization: only projects visible to the membership are selectable (enforced in P2).
 */
class ProjectSelector extends Component
{
    public ?string $selected = null;

    public function mount(): void
    {
        $this->selected = session('project_filter');
    }

    public function updatedSelected(?string $value): void
    {
        session(['project_filter' => $value ?: null]);
        $this->dispatch('project-filter-changed', projectId: $value);
    }

    public function render()
    {
        $projects = [];
        if (class_exists(Project::class) && app(TenantContext::class)->tenant()) {
            try {
                $projects = Project::query()->where('status', '!=', 'archived')->orderBy('name')->get(['id', 'name']);
            } catch (\Throwable) {
                $projects = [];
            }
        }

        return view('livewire.project-selector', ['projects' => $projects]);
    }
}
