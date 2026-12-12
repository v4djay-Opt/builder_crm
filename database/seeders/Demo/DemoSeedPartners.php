<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Domain\Partners\PartnerService;
use App\Domain\PostSales\PostSalesService;
use App\Models\AgreementTracker;
use App\Models\Booking;
use App\Models\ConstructionMilestone;
use App\Models\Membership;
use App\Models\Partner;
use App\Models\PartnerCommission;
use App\Models\PossessionChecklist;
use App\Models\Project;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

/** P6 demo: 4 partners, registrations, commissions, milestones, service requests, possession. */
class DemoSeedPartners extends Seeder
{
    public function run(): void
    {
        DemoSupport::seedRng(606);
        $tenant = Tenant::where('slug', DemoSeeder::MAIN_TENANT_SLUG)->firstOrFail();
        $admin = Membership::where('tenant_id', $tenant->id)->whereHas('user', fn ($q) => $q->where('email', 'admin.demo@example.test'))->firstOrFail();
        app(TenantContext::class)->set($tenant, $admin, $admin->user);

        if (\App\Models\PartnerRegistration::withoutTenantScope()->where('tenant_id', $tenant->id)->count() >= 4) {
            return;
        }

        $service = app(PartnerService::class);
        $projects = Project::withoutTenantScope()->where('tenant_id', $tenant->id)->pluck('id')->all();
        $partnerUsers = User::whereIn('email', ['partner1.demo@example.test', 'partner2.demo@example.test', 'partner3.demo@example.test', 'partner4.demo@example.test'])->get()->values();

        $specs = [
            ['Skyline Realty Advisors', 150, 'percent'],
            ['UrbanNest Consultants', 200, 'percent'],
            ['HomeBridge Network', 50000000, 'flat'],
            ['PrimeKeys Associates', 175, 'percent'],
        ];
        $partners = [];
        foreach ($specs as $i => [$name, $value, $kind]) {
            $partner = new Partner([
                'id' => DemoSupport::uuid('partner:'.$i),
                'company_name' => $name,
                'contact_person' => 'Demo Partner User '.($i + 1),
                'phone_e164' => '+919876543'.str_pad((string) (300 + $i), 3, '0', STR_PAD_LEFT),
                'email' => "partner{$i}.demo@example.test",
                'status' => 'active',
                'commission_kind' => $kind,
                'commission_value' => $kind === 'percent' ? $value : $value,
                'commission_base' => 'agreed',
                'attribution_window_days' => 30,
                'project_ids' => null,
                'user_id' => $partnerUsers[$i]->id ?? null,
            ]);
            $partner->tenant_id = $tenant->id;
            $partner->save();
            $partners[] = $partner;
        }

        // registrations: some accepted, one conflict resolved
        $bookings = Booking::withoutTenantScope()->where('tenant_id', $tenant->id)->where('status', 'booked')->with('customer.contact')->get();
        $pi = 0;
        foreach ($bookings->take(6) as $booking) {
            $contact = $booking->customer->contact ?? null;
            if (! $contact) {
                continue;
            }
            $partner = $partners[$pi % 4];
            $reg = $service->register($partner, [
                'customer_name' => $contact->name,
                'customer_phone' => $contact->phone_e164 ?? '+91987654'.str_pad((string) (400 + $pi), 4, '0', STR_PAD_LEFT),
                'consent_confirmed' => true,
                'project_id' => $booking->project_id,
                'note' => 'Demo registration',
            ]);
            $reg->forceFill(['status' => 'accepted', 'lead_id' => $booking->lead_id, 'reviewed_by' => $admin->id, 'reviewed_at' => now()])->save();

            // commission lifecycle: first two fully paid, next two approved, rest pending
            $commission = $service->computeCommission($reg->fresh(), $booking);
            if ($pi < 2) {
                $service->markEligible($commission);
                $service->approve($commission->fresh(), $admin->id);
                $half = intdiv((int) $commission->amount_paise, 2);
                $service->postPayout($commission->fresh(), $half, 'UTR-DEMO-'.$pi.'-1', now()->subDays(10)->toDateString(), $admin->id);
                $service->postPayout($commission->fresh(), (int) $commission->amount_paise - $half, 'UTR-DEMO-'.$pi.'-2', now()->subDays(3)->toDateString(), $admin->id);
            } elseif ($pi < 4) {
                $service->markEligible($commission);
                $service->approve($commission->fresh(), $admin->id);
            }
            $pi++;
        }

        // construction milestones per project
        $ps = app(PostSalesService::class);
        foreach (Project::withoutTenantScope()->where('tenant_id', $tenant->id)->get() as $project) {
            foreach ([['excavation', 'Excavation Complete', -90, 'approved'], ['plinth', 'Plinth Completion', -30, 'approved'], ['slab5', '5th Floor Slab', 30, 'in_progress'], ['structure', 'Structure Complete', 120, 'pending'], ['finishing', 'Finishing & Handover', 240, 'pending']] as $j => [$key, $label, $days, $status]) {
                $ms = new ConstructionMilestone([
                    'id' => DemoSupport::uuid('milestone:'.$project->id.':'.$key),
                    'project_id' => $project->id,
                    'milestone_key' => $key,
                    'label' => $label,
                    'planned_date' => now()->addDays($days)->toDateString(),
                    'progress_percent' => $status === 'approved' ? 100 : ($status === 'in_progress' ? 40 : 0),
                    'status' => $status,
                    'actual_date' => $status === 'approved' ? now()->addDays($days)->toDateString() : null,
                ]);
                $ms->tenant_id = $tenant->id;
                $ms->save();
            }
        }

        // agreements + possession checklists + a couple of service requests
        foreach ($bookings as $idx => $booking) {
            $agreement = AgreementTracker::firstOrCreate(
                ['tenant_id' => $tenant->id, 'booking_id' => $booking->id],
                ['id' => DemoSupport::uuid('agreement:'.$booking->id), 'status' => $idx % 2 === 0 ? 'signed' : 'prepared']
            );
            if ($agreement->status === 'signed') {
                $agreement->forceFill(['signed_at' => now()->subDays(20)->toDateString()])->save();
            }
            PossessionChecklist::firstOrCreate(
                ['tenant_id' => $tenant->id, 'booking_id' => $booking->id],
                ['id' => DemoSupport::uuid('checklist:'.$booking->id), 'inspection_done' => $idx % 3 === 0, 'documents_complete' => $idx % 3 === 0]
            );
        }
        $srTypes = [['complaint', 'Seepage near balcony', 'high', 'in_progress'], ['document', 'Copy of agreement for bank loan', 'medium', 'open'], ['modification', 'Kitchen platform extension', 'low', 'resolved']];
        foreach ($bookings->take(3) as $k => $booking) {
            [$type, $subject, $priority, $status] = $srTypes[$k];
            $sr = $ps->createRequest([
                'type' => $type, 'subject' => $subject, 'priority' => $priority,
                'booking_id' => $booking->id, 'customer_id' => $booking->customer_id,
            ], $admin->id);
            if ($status !== 'open') {
                $ps->transitionRequest($sr->fresh(), $status === 'resolved' ? 'in_progress' : $status, $admin->id);
                if ($status === 'resolved') {
                    $ps->transitionRequest($sr->fresh(), 'resolved', $admin->id);
                }
            }
        }
    }
}
