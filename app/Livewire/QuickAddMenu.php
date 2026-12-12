<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Services\AccessService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Route;
use Livewire\Component;

class QuickAddMenu extends Component
{
    public function render()
    {
        $membership = app(TenantContext::class)->membership();
        $access = app(AccessService::class);
        $items = [];
        if ($membership) {
            if ($access->can($membership, 'lead.create') && Route::has('leads.create')) {
                $items[] = ['route' => 'leads.create', 'label' => 'Add Lead', 'icon' => 'leads'];
            }
            if ($access->can($membership, 'followup.manage') && Route::has('followups.index')) {
                $items[] = ['route' => 'followups.index', 'label' => 'Schedule Follow-up', 'icon' => 'followups'];
            }
            if ($access->can($membership, 'visit.manage') && Route::has('visits.index')) {
                $items[] = ['route' => 'visits.index', 'label' => 'Schedule Site Visit', 'icon' => 'visits'];
            }
            if ($access->can($membership, 'payment.post') && Route::has('payments.index')) {
                $items[] = ['route' => 'payments.index', 'label' => 'Record Payment', 'icon' => 'payments'];
            }
        }

        return view('livewire.quick-add-menu', ['items' => $items]);
    }
}
