<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Domain\Payments\LedgerService;
use App\Models\Booking;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

/** P5 demo: payments across bookings — full, partial, credit, one approved reversal. */
class DemoSeedCollections extends Seeder
{
    public function run(): void
    {
        DemoSupport::seedRng(505);
        $tenant = Tenant::where('slug', DemoSeeder::MAIN_TENANT_SLUG)->firstOrFail();
        $admin = Membership::where('tenant_id', $tenant->id)->whereHas('user', fn ($q) => $q->where('email', 'admin.demo@example.test'))->firstOrFail();
        $head = Membership::where('tenant_id', $tenant->id)->whereHas('user', fn ($q) => $q->where('email', 'head1.demo@example.test'))->firstOrFail();
        $accountant = Membership::where('tenant_id', $tenant->id)->whereHas('user', fn ($q) => $q->where('email', 'acc1.demo@example.test'))->first();
        app(TenantContext::class)->set($tenant, $admin, $admin->user);

        if (Payment::withoutTenantScope()->where('tenant_id', $tenant->id)->count() >= 5) {
            return;
        }

        $ledger = app(LedgerService::class);
        $bookings = Booking::withoutTenantScope()->where('tenant_id', $tenant->id)->where('status', 'booked')->whereHas('instalments')->with('instalments')->get();

        foreach ($bookings as $idx => $booking) {
            try {
                $first = $booking->instalments->first();
                $second = $booking->instalments->skip(1)->first();

                // token instalment — most paid in full
                if ($first) {
                    $ledger->postPayment($booking, [
                        'amount_paise' => (int) $first->amount_paise,
                        'method' => DemoSupport::pick(['bank_transfer', 'bank_transfer', 'cheque', 'cash']),
                        'payment_date' => now()->subDays(DemoSupport::int(5, 40))->toDateString(),
                        'reference' => 'UTR-DEMO-'.$idx.'001',
                        'idempotency_key' => 'demo-pay-'.$idx.'-token',
                    ], $accountant?->id ?? $admin->id);
                }

                // second instalment: partial on some
                if ($second && $idx % 2 === 0) {
                    $ledger->postPayment($booking, [
                        'amount_paise' => intdiv((int) $second->amount_paise, 2),
                        'method' => 'bank_transfer',
                        'payment_date' => now()->subDays(DemoSupport::int(1, 10))->toDateString(),
                        'reference' => 'UTR-DEMO-'.$idx.'002',
                        'idempotency_key' => 'demo-pay-'.$idx.'-partial',
                    ], $accountant?->id ?? $admin->id);
                }
            } catch (\Throwable) {
                continue;
            }
        }

        // one reversal demo: first payment of first booking reversed with approval
        $firstPayment = Payment::withoutTenantScope()->where('tenant_id', $tenant->id)->where('kind', 'payment')->orderBy('created_at')->first();
        if ($firstPayment) {
            try {
                $ledger->requestReversal($firstPayment, 'Cheque returned by bank', $accountant?->id ?? $admin->id);
                $ledger->approveReversal($firstPayment->fresh(), $head->id);
            } catch (\Throwable) {
            }
        }

        // a couple of demands
        foreach ($bookings->take(2) as $idx => $booking) {
            $unpaid = $booking->instalments->skip(1)->first();
            if ($unpaid) {
                try {
                    $ledger->issueDemand($booking, $unpaid->id, (int) $unpaid->amount_paise, now()->addDays(15)->toDateString(), $admin->id);
                } catch (\Throwable) {
                }
            }
        }
    }
}
