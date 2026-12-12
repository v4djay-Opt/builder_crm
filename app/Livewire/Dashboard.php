<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class Dashboard extends Component
{
    public string $dateFrom = '';

    public string $dateTo = '';

    public function mount(): void
    {
        $tz = 'Asia/Kolkata';
        $this->dateFrom = now($tz)->startOfMonth()->toDateString();
        $this->dateTo = now($tz)->toDateString();
    }

    public function render()
    {
        // Real queries only. Modules arrive in later phases; until then their counts are zero rows in real tables.
        $from = $this->dateFrom.' 00:00:00';
        $to = $this->dateTo.' 23:59:59';
        $kpis = [
            'leads' => 0, 'visits' => 0, 'bookings' => 0, 'bookingValue' => 0, 'outstanding' => 0, 'availableUnits' => 0,
        ];
        if (Schema::hasTable('leads')) {
            $kpis['leads'] = DB::table('leads')->where('tenant_id', app(TenantContext::class)->tenantId())->whereBetween('created_at', [$from, $to])->count();
        }
        if (Schema::hasTable('visits')) {
            $kpis['visits'] = DB::table('visits')->where('tenant_id', app(TenantContext::class)->tenantId())->where('status', 'completed')->whereBetween('completed_at', [$from, $to])->count();
        }
        if (Schema::hasTable('bookings')) {
            $kpis['bookings'] = DB::table('bookings')->where('tenant_id', app(TenantContext::class)->tenantId())->where('status', 'approved')->whereBetween('approved_at', [$from, $to])->count();
        }

        return view('livewire.dashboard', ['kpis' => $kpis, 'username' => app(TenantContext::class)->user()?->name ?? 'User']);
    }
}
