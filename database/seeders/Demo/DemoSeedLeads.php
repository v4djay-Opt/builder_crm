<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Domain\Leads\AssignmentService;
use App\Domain\Leads\FollowUpService;
use App\Domain\Leads\LeadIntakeService;
use App\Domain\Leads\SiteVisitService;
use App\Domain\Leads\StageTransitionService;
use App\Models\Lead;
use App\Models\Membership;
use App\Models\PipelineStage;
use App\Models\Project;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

/** P3 demo: ~120 leads across projects, stages, sources; follow-ups and visits. */
class DemoSeedLeads extends Seeder
{
    public function run(): void
    {
        DemoSupport::seedRng(303);
        $tenant = Tenant::where('slug', DemoSeeder::MAIN_TENANT_SLUG)->firstOrFail();
        $admin = Membership::where('tenant_id', $tenant->id)->whereHas('user', fn ($q) => $q->where('email', 'admin.demo@example.test'))->firstOrFail();
        app(TenantContext::class)->set($tenant, $admin, $admin->user);

        // ensure pipeline stages exist for tenants provisioned before P3
        app(\App\Services\TenantProvisioner::class)->provisionPipeline($tenant);
        $iso = Tenant::where('slug', DemoSeeder::ISO_TENANT_SLUG)->first();
        if ($iso) {
            app(\App\Services\TenantProvisioner::class)->provisionPipeline($iso);
        }

        if (Lead::withoutTenantScope()->where('tenant_id', $tenant->id)->count() > 20) {
            return; // idempotent: already seeded
        }

        $projects = Project::withoutTenantScope()->where('tenant_id', $tenant->id)->get();
        $intake = app(LeadIntakeService::class);
        $sources = ['meta', 'google', 'website', 'referral', 'walkin', 'property_portal', 'manual'];
        $firstNames = ['Aarav', 'Vihaan', 'Ananya', 'Diya', 'Kabir', 'Ira', 'Advait', 'Myra', 'Reyansh', 'Aisha', 'Arjun', 'Sara', 'Vivaan', 'Navya', 'Krishna', 'Anika', 'Rohan', 'Priya', 'Aditya', 'Kavya'];
        $lastNames = ['Sharma', 'Patel', 'Iyer', 'Khan', 'Mehta', 'Reddy', 'Nair', 'Gupta', 'Das', 'Kulkarni'];

        $leads = [];
        for ($i = 1; $i <= 120; $i++) {
            $name = DemoSupport::pick($firstNames).' '.DemoSupport::pick($lastNames);
            $project = DemoSupport::pick($projects->all());
            $source = DemoSupport::pick($sources);
            $submission = $intake->submit([
                'name' => $name,
                'phone' => '+91 9'.str_pad((string) (100000000 + $i * 137), 9, '0', STR_PAD_LEFT),
                'email' => DemoSupport::int(1, 100) <= 60 ? strtolower(str_replace(' ', '.', $name)).'@example.test' : null,
                'project_id' => $project->id,
                'source' => $source,
                'budget_min_paise' => DemoSupport::int(40, 80) * 100000 * 100,
                'budget_max_paise' => DemoSupport::int(90, 200) * 100000 * 100,
                'purchase_timeline' => DemoSupport::pick(['immediate', '1-3 months', '3-6 months', '6+ months']),
            ], $source === 'meta' || $source === 'google' ? $source : ($source === 'website' ? 'website' : 'manual'), 'demo-lead-'.$i);
            if ($submission->lead_id) {
                $leads[] = Lead::withoutTenantScope()->find($submission->lead_id);
            }
        }

        // spread across stages deterministically
        $stageKeys = ['contacted', 'qualified', 'visit_planned', 'negotiation', 'booking_pending', 'lost'];
        $transition = app(StageTransitionService::class);
        foreach ($leads as $idx => $lead) {
            if ($idx % 3 === 0) {
                $key = $stageKeys[$idx % count($stageKeys)];
                $stage = PipelineStage::withoutTenantScope()->where('tenant_id', $tenant->id)->where('system_key', $key)->first();
                try {
                    $transition->move($lead, $stage->id, $lead->version, $key === 'lost' ? 'Budget mismatch' : null);
                } catch (\Throwable) {
                }
            }
        }

        // follow-ups: mix of overdue, today, upcoming
        $fuService = app(FollowUpService::class);
        $owners = Membership::query()->where('tenant_id', $tenant->id)->where('is_active', true)->pluck('id')->all();
        foreach (array_slice($leads, 0, 40) as $idx => $lead) {
            $offset = $idx % 4 === 0 ? -DemoSupport::int(2, 48) : DemoSupport::int(2, 72);
            $fuService->create($lead->id, null, DemoSupport::pick(FollowUpService::TYPES), now()->addHours($offset), DemoSupport::pick($owners), 'Demo follow-up note');
        }

        // visits: some completed with feedback, some upcoming
        $visitService = app(SiteVisitService::class);
        foreach (array_slice($leads, 10, 15) as $idx => $lead) {
            if (! $lead->project_id) {
                continue;
            }
            $at = $idx % 2 === 0 ? now()->subDays(DemoSupport::int(1, 10)) : now()->addDays(DemoSupport::int(1, 7));
            $visit = $visitService->schedule($lead->id, $lead->project_id, DemoSupport::pick($owners), $at, 'Site office');
            if ($at->isPast()) {
                $visitService->complete($visit, 'interested', 'Family liked the layout; comparing financing options.');
            }
        }

        // a few needs-review submissions (missing phone) for the review queue
        for ($i = 1; $i <= 5; $i++) {
            $intake->submit(['name' => 'Review Case '.$i, 'phone' => '123', 'source' => 'website'], 'website', 'demo-review-'.$i);
        }
    }
}
