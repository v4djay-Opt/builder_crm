<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Domain\Bookings\BookingService;
use App\Models\Booking;
use App\Models\Lead;
use App\Models\Membership;
use App\Models\PaymentPlanTemplate;
use App\Models\PaymentPlanTemplateItem;
use App\Models\Tenant;
use App\Models\Unit;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

/** P4 demo: plan templates + a spread of bookings in various states. */
class DemoSeedBookings extends Seeder
{
    public function run(): void
    {
        DemoSupport::seedRng(404);
        $tenant = Tenant::where('slug', DemoSeeder::MAIN_TENANT_SLUG)->firstOrFail();
        $admin = Membership::where('tenant_id', $tenant->id)->whereHas('user', fn ($q) => $q->where('email', 'admin.demo@example.test'))->firstOrFail();
        $head = Membership::where('tenant_id', $tenant->id)->whereHas('user', fn ($q) => $q->where('email', 'head1.demo@example.test'))->firstOrFail();
        app(TenantContext::class)->set($tenant, $admin, $admin->user);

        // Payment plan templates (idempotent)
        $clp = PaymentPlanTemplate::withoutTenantScope()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'Construction Linked Plan'],
            ['id' => DemoSupport::uuid('plan:clp'), 'version' => 1, 'active' => true]
        );
        $items = [
            ['Token', 'percent', 500, 'on_booking', null, null, 1],
            ['On Agreement', 'percent', 1500, 'days_after_booking', 30, null, 2],
            ['Plinth Completion', 'percent', 2000, 'construction_milestone', null, 'plinth', 3],
            ['Slab Completion', 'percent', 3000, 'construction_milestone', null, 'slab', 4],
            ['Finishing', 'percent', 2000, 'construction_milestone', null, 'finishing', 5],
            ['On Possession', 'percent', 1500, 'construction_milestone', null, 'possession', 6],
        ];
        foreach ($items as [$label, $kind, $value, $rule, $days, $milestone, $order]) {
            PaymentPlanTemplateItem::withoutTenantScope()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'template_id' => $clp->id, 'label' => $label],
                [
                    'id' => DemoSupport::uuid('planitem:'.$label),
                    'kind' => $kind, 'value' => $value, 'due_rule' => $rule,
                    'due_days' => $days, 'milestone_key' => $milestone, 'sort_order' => $order,
                ]
            );
        }

        if (Booking::withoutTenantScope()->where('tenant_id', $tenant->id)->count() >= 8) {
            return;
        }

        $service = app(BookingService::class);
        $template = PaymentPlanTemplate::with('items')->where('tenant_id', $tenant->id)->first();
        $leads = Lead::withoutTenantScope()->where('tenant_id', $tenant->id)->whereIn('status', ['open'])->whereNotNull('project_id')->limit(12)->get();
        $units = Unit::withoutTenantScope()->where('tenant_id', $tenant->id)->where('status', 'available')->whereHas('currentPrice')->limit(12)->get();

        foreach ($units as $idx => $unit) {
            $lead = $leads[$idx % max(1, $leads->count())] ?? null;
            if (! $lead) {
                break;
            }
            try {
                $booking = $service->createDraft([
                    'unit_id' => $unit->id,
                    'lead_id' => $lead->id,
                    'contact_id' => $lead->contact_id,
                    'discount_paise' => $idx % 3 === 0 ? 50000 * 100 : 0,
                    'discount_reason' => $idx % 3 === 0 ? 'Festive offer' : null,
                    'plan_template_id' => $template->id,
                    'idempotency_key' => 'demo-booking-'.$idx,
                ], $admin->id);

                $booking->forceFill(['plan_snapshot' => [
                    'template_id' => $template->id,
                    'name' => $template->name,
                    'version' => $template->version,
                    'items' => $template->items->map(fn ($i) => [
                        'label' => $i->label, 'kind' => $i->kind, 'value' => (int) $i->value,
                        'due_rule' => $i->due_rule, 'due_days' => $i->due_days,
                        'milestone_key' => $i->milestone_key, 'sort_order' => $i->sort_order,
                    ])->all(),
                ]])->save();

                $service->submitForApproval($booking, $admin->id);

                // most approved, a few left pending, one rejected
                if ($idx === 3) {
                    $service->reject($booking, $head->id, 'Discount beyond approved threshold');
                } elseif ($idx !== 5) {
                    $service->approve($booking, $head->id);
                }
            } catch (\Throwable) {
                continue; // demo resilience — leads reuse is fine
            }
        }
    }
}
