<?php

declare(strict_types=1);

namespace App\Livewire\Reports;

use App\Services\AccessService;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts::app')]
class Index extends Component
{
    public string $report = 'collections';
    public string $dateFrom = '';
    public string $dateTo = '';

    public function mount(): void
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'report.read'), 403);
        $this->dateFrom = now('Asia/Kolkata')->startOfMonth()->toDateString();
        $this->dateTo = now('Asia/Kolkata')->toDateString();
    }

    private function tenantId(): string
    {
        return app(TenantContext::class)->requireTenantId();
    }

    /** @return array{headers:array,rows:array} */
    private function data(): array
    {
        $t = $this->tenantId();
        $from = $this->dateFrom;
        $to = $this->dateTo;

        return match ($this->report) {
            'collections' => [
                'headers' => ['Date', 'Reference', 'Customer', 'Method', 'Amount'],
                'rows' => DB::table('payments')
                    ->join('bookings', 'bookings.id', '=', 'payments.booking_id')
                    ->join('customers', 'customers.id', '=', 'bookings.customer_id')
                    ->join('contacts', 'contacts.id', '=', 'customers.contact_id')
                    ->where('payments.tenant_id', $t)->where('payments.status', 'posted')
                    ->whereBetween('payments.payment_date', [$from, $to])
                    ->orderBy('payments.payment_date')
                    ->selectRaw('payments.payment_date, payments.reference, contacts.name, payments.method, payments.amount_paise')
                    ->get()->map(fn ($r) => [$r->payment_date, $r->reference, $r->name, $r->method, Money::format($r->amount_paise)])->all(),
            ],
            'ageing' => [
                'headers' => ['Customer', 'Unit', 'Instalment', 'Due date', 'Days overdue', 'Outstanding'],
                'rows' => DB::table('instalments')
                    ->join('bookings', 'bookings.id', '=', 'instalments.booking_id')
                    ->join('customers', 'customers.id', '=', 'bookings.customer_id')
                    ->join('contacts', 'contacts.id', '=', 'customers.contact_id')
                    ->join('units', 'units.id', '=', 'bookings.unit_id')
                    ->where('instalments.tenant_id', $t)
                    ->whereNotNull('instalments.due_date')->where('instalments.due_date', '<', now()->toDateString())
                    ->selectRaw('contacts.name, units.unit_number, instalments.label, instalments.due_date, instalments.amount_paise, instalments.id, DATEDIFF(CURDATE(), instalments.due_date) as days_overdue')
                    ->orderByDesc('days_overdue')->limit(200)
                    ->get()->map(function ($r) {
                        $paid = (int) DB::table('payment_allocations')->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
                            ->where('payment_allocations.instalment_id', $r->id)->where('payments.status', 'posted')->sum('payment_allocations.amount_paise');
                        $outstanding = (int) $r->amount_paise - $paid;

                        return $outstanding > 0 ? [$r->name, $r->unit_number, $r->label, $r->due_date, $r->days_overdue, Money::format($outstanding)] : null;
                    })->filter()->values()->all(),
            ],
            'source_performance' => [
                'headers' => ['Source', 'Leads', 'Booked', 'Conversion %'],
                'rows' => collect(DB::table('leads')->where('tenant_id', $t)->selectRaw('source, COUNT(*) as leads')->groupBy('source')->get())
                    ->map(function ($r) use ($t) {
                        $booked = DB::table('bookings')->where('tenant_id', $t)->whereIn('status', ['booked', 'completed'])
                            ->whereIn('lead_id', DB::table('leads')->where('tenant_id', $t)->where('source', $r->source)->select('id'))->count();

                        return [$r->source, $r->leads, $booked, $r->leads ? round($booked / $r->leads * 100, 1) : 0];
                    })->all(),
            ],
            'partner_commissions' => [
                'headers' => ['Partner', 'Commissions', 'Paid', 'Outstanding'],
                'rows' => DB::table('partners')
                    ->where('partners.tenant_id', $t)
                    ->selectRaw('partners.company_name,
                        COALESCE((SELECT SUM(amount_paise) FROM partner_commissions pc WHERE pc.partner_id = partners.id AND pc.amount_paise > 0 AND pc.status != "cancelled"),0) as total,
                        COALESCE((SELECT SUM(amount_paise) FROM partner_payouts pp WHERE pp.partner_id = partners.id),0) as paid')
                    ->get()->map(fn ($r) => [$r->company_name, Money::format($r->total), Money::format($r->paid), Money::format(max(0, $r->total - $r->paid))])->all(),
            ],
            default => ['headers' => [], 'rows' => []],
        };
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(app(AccessService::class)->can(app(TenantContext::class)->membership(), 'report.export'), 403);
        $data = $this->data();
        $name = $this->report.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $data['headers']);
            foreach ($data['rows'] as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }

    public function render()
    {
        return view('livewire.reports.index', ['data' => $this->data()]);
    }
}
