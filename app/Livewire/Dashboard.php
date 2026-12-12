<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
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
        $tenantId = app(TenantContext::class)->tenantId();
        $from = $this->dateFrom.' 00:00:00';
        $to = $this->dateTo.' 23:59:59';

        $kpis = [
            'leads' => DB::table('leads')->where('tenant_id', $tenantId)->whereBetween('created_at', [$from, $to])->count(),
            'visits' => DB::table('site_visits')->where('tenant_id', $tenantId)->where('status', 'completed')->whereBetween('completed_at', [$from, $to])->count(),
            'bookings' => DB::table('bookings')->where('tenant_id', $tenantId)->whereIn('status', ['booked', 'completed'])->whereBetween('created_at', [$from, $to])->count(),
            'collections' => (int) DB::table('payments')->where('tenant_id', $tenantId)->where('status', 'posted')->whereBetween('payment_date', [$this->dateFrom, $this->dateTo])->sum('amount_paise'),
            'overdue' => (int) DB::table('instalments')->where('tenant_id', $tenantId)->whereNotNull('due_date')->where('due_date', '<', now()->toDateString())
                ->whereRaw('amount_paise > COALESCE((SELECT SUM(pa.amount_paise) FROM payment_allocations pa JOIN payments p ON p.id = pa.payment_id WHERE pa.instalment_id = instalments.id AND p.status = ?), 0)', ['posted'])
                ->selectRaw('SUM(amount_paise - COALESCE((SELECT SUM(pa.amount_paise) FROM payment_allocations pa JOIN payments p ON p.id = pa.payment_id WHERE pa.instalment_id = instalments.id AND p.status = ?), 0)) as x', ['posted'])
                ->value('x') ?? 0,
            'availableUnits' => DB::table('units')->where('tenant_id', $tenantId)->where('status', 'available')->count(),
        ];

        // pipeline funnel: leads per stage
        $funnel = DB::table('leads')
            ->join('pipeline_stages', 'pipeline_stages.id', '=', 'leads.stage_id')
            ->where('leads.tenant_id', $tenantId)
            ->whereIn('leads.status', ['open', 'unassigned'])
            ->selectRaw('pipeline_stages.name as stage, pipeline_stages.sort_order, COUNT(*) as total')
            ->groupBy('pipeline_stages.id', 'pipeline_stages.name', 'pipeline_stages.sort_order')
            ->orderBy('pipeline_stages.sort_order')
            ->get();

        // monthly collections — last 6 months
        $collections = DB::table('payments')
            ->where('tenant_id', $tenantId)->where('status', 'posted')
            ->where('payment_date', '>=', now()->subMonths(5)->startOfMonth()->toDateString())
            ->selectRaw("DATE_FORMAT(payment_date, '%Y-%m') as month, SUM(amount_paise) as total")
            ->groupBy('month')->orderBy('month')->get();

        // lead sources in range
        $sources = DB::table('leads')
            ->where('tenant_id', $tenantId)->whereBetween('created_at', [$from, $to])
            ->selectRaw('source, COUNT(*) as total')->groupBy('source')->orderByDesc('total')->limit(8)->get();

        return view('livewire.dashboard', [
            'kpis' => $kpis,
            'funnel' => $funnel,
            'collections' => $collections,
            'sources' => $sources,
            'username' => app(TenantContext::class)->user()?->name ?? 'User',
        ]);
    }
}
