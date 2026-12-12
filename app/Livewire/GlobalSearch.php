<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Services\SearchService;
use Livewire\Attributes\On;
use Livewire\Component;

/** Ctrl+K global search over leads/customers/projects/units/bookings — scope enforced server-side per type. */
class GlobalSearch extends Component
{
    public bool $open = false;

    public string $query = '';

    #[On('crm:open-search')]
    public function openSearch(): void
    {
        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
        $this->query = '';
    }

    public function render()
    {
        $groups = [];
        $q = trim($this->query);
        if ($this->open && strlen($q) >= 2) {
            $groups = app(SearchService::class)->search($q);
        }

        return view('livewire.global-search', ['groups' => $groups, 'resultsId' => 'gs-results']);
    }
}
