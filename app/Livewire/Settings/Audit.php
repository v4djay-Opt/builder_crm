<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Services\AccessService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
class Audit extends Component
{
    use WithPagination;

    public string $actionFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public function render()
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'audit.read'), 403);
        $rows = DB::table('audit_logs')
            ->where('tenant_id', app(TenantContext::class)->tenantId())
            ->when($this->actionFilter, fn ($q) => $q->where('action', 'like', $this->actionFilter.'%'))
            ->when($this->dateFrom, fn ($q) => $q->where('created_at', '>=', $this->dateFrom.' 00:00:00'))
            ->when($this->dateTo, fn ($q) => $q->where('created_at', '<=', $this->dateTo.' 23:59:59'))
            ->orderByDesc('created_at')
            ->paginate(25);

        return view('livewire.settings.audit', ['rows' => $rows]);
    }
}
