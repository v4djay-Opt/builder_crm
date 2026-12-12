<?php

declare(strict_types=1);

namespace Tests\Feature\Leads;

use App\Domain\Leads\FollowUpService;
use App\Domain\Leads\LeadIntakeService;
use App\Domain\Leads\PhoneNumber;
use App\Domain\Leads\SiteVisitService;
use App\Domain\Leads\StageTransitionService;
use App\Models\DuplicateCandidate;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadSubmission;
use App\Models\Membership;
use App\Models\PipelineStage;
use App\Models\Project;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class LeadIntakeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo(1);
        $this->seedDemo(2);
        $membership = $this->withTenantContext();
        app(\App\Services\TenantProvisioner::class)->provisionPipeline(\App\Models\Tenant::firstOrFail());
    }

    private function projectId(): string
    {
        return Project::where('code', 'AST')->firstOrFail()->id;
    }

    public function test_phone_normalization(): void
    {
        $this->assertSame('+919876543210', PhoneNumber::normalize('98765 43210'));
        $this->assertSame('+919876543210', PhoneNumber::normalize('+91 98765-43210'));
        $this->assertNull(PhoneNumber::normalize('123'));
    }

    public function test_manual_intake_creates_lead_with_assignment(): void
    {
        $intake = app(LeadIntakeService::class);
        $sub = $intake->submit(['name' => 'Test Buyer', 'phone' => '9876500001', 'project_id' => $this->projectId(), 'source' => 'manual'], 'manual');
        $this->assertSame('created', $sub->resolution);
        $lead = Lead::findOrFail($sub->lead_id);
        $this->assertNotNull($lead->owner_membership_id, 'round robin assigns an owner');
        $this->assertNotNull($lead->stage_id);
        $this->assertSame('open', $lead->status);
    }

    public function test_replay_same_external_id_is_idempotent(): void
    {
        $intake = app(LeadIntakeService::class);
        $data = ['name' => 'Replay Buyer', 'phone' => '9876500002', 'project_id' => $this->projectId(), 'source' => 'meta'];
        $first = $intake->submit($data, 'meta', 'ext-1');
        $second = $intake->submit($data, 'meta', 'ext-1');
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, LeadSubmission::where('external_id', 'ext-1')->count());
    }

    public function test_exact_match_same_project_attaches_not_duplicates(): void
    {
        $intake = app(LeadIntakeService::class);
        $data = ['name' => 'Same Buyer', 'phone' => '9876500003', 'project_id' => $this->projectId(), 'source' => 'meta'];
        $first = $intake->submit($data, 'meta', 'ext-a');
        $second = $intake->submit($data, 'website', 'ext-b');
        $this->assertSame('attached', $second->resolution);
        $this->assertSame($first->lead_id, $second->lead_id);
        $this->assertSame(1, Lead::whereHas('contact', fn ($q) => $q->where('phone_e164', '+919876500003'))->count());
    }

    public function test_same_contact_different_project_creates_review_candidate(): void
    {
        $intake = app(LeadIntakeService::class);
        $data = ['name' => 'Cross Buyer', 'phone' => '9876500004', 'project_id' => $this->projectId(), 'source' => 'meta'];
        $intake->submit($data, 'meta', 'ext-c1');
        $otherProject = Project::where('code', 'MDV')->firstOrFail();
        $second = $intake->submit(array_merge($data, ['project_id' => $otherProject->id]), 'website', 'ext-c2');
        $this->assertSame('created', $second->resolution);
        $this->assertSame(1, DuplicateCandidate::count(), 'different project = distinct lead + review candidate');
    }

    public function test_missing_phone_goes_to_needs_review_not_dropped(): void
    {
        $intake = app(LeadIntakeService::class);
        $sub = $intake->submit(['name' => 'No Contact', 'phone' => '12', 'source' => 'website'], 'website', 'ext-nc');
        $this->assertSame('needs_review', $sub->resolution);
        $this->assertNull($sub->lead_id);
        $this->assertNotEmpty($sub->payload);
    }

    public function test_stage_move_requires_version_and_lost_requires_reason(): void
    {
        $intake = app(LeadIntakeService::class);
        $sub = $intake->submit(['name' => 'Mover', 'phone' => '9876500005', 'project_id' => $this->projectId(), 'source' => 'manual'], 'manual');
        $lead = Lead::findOrFail($sub->lead_id);
        $service = app(StageTransitionService::class);
        $lost = PipelineStage::where('system_key', 'lost')->firstOrFail();

        // lost without reason rejected
        try {
            $service->move($lead, $lost->id, $lead->version);
            $this->fail('expected 422');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }

        $service->move($lead, $lost->id, $lead->version, 'Not interested');
        $this->assertSame('lost', $lead->fresh()->status);

        // stale version rejected
        $this->expectException(ConflictHttpException::class);
        $service->move($lead->fresh(), PipelineStage::where('system_key', 'new')->firstOrFail()->id, 1, null, true);
    }

    public function test_won_stage_cannot_be_dragged(): void
    {
        $intake = app(LeadIntakeService::class);
        $sub = $intake->submit(['name' => 'Winner', 'phone' => '9876500006', 'project_id' => $this->projectId(), 'source' => 'manual'], 'manual');
        $lead = Lead::findOrFail($sub->lead_id);
        $won = PipelineStage::where('system_key', 'won')->firstOrFail();
        $this->expectException(HttpException::class);
        app(StageTransitionService::class)->move($lead, $won->id, $lead->version);
    }

    public function test_followup_completion_requires_valid_outcome_and_syncs_next(): void
    {
        $intake = app(LeadIntakeService::class);
        $sub = $intake->submit(['name' => 'FU Test', 'phone' => '9876500007', 'project_id' => $this->projectId(), 'source' => 'manual'], 'manual');
        $lead = Lead::findOrFail($sub->lead_id);
        $assignee = Membership::where('tenant_id', $lead->tenant_id)->firstOrFail();

        $service = app(FollowUpService::class);
        $fu = $service->create($lead->id, null, 'call', now()->addHours(3), $assignee->id);
        $this->assertNotNull($lead->fresh()->next_followup_at);

        $service->complete($fu, 'contacted', 'Spoke, wants callback');
        $this->assertNull($lead->fresh()->next_followup_at);
        $this->assertSame('completed', $fu->fresh()->status);
    }

    public function test_visit_completion_requires_feedback(): void
    {
        $intake = app(LeadIntakeService::class);
        $sub = $intake->submit(['name' => 'Visitor', 'phone' => '9876500008', 'project_id' => $this->projectId(), 'source' => 'manual'], 'manual');
        $lead = Lead::findOrFail($sub->lead_id);
        $assignee = Membership::where('tenant_id', $lead->tenant_id)->firstOrFail();

        $service = app(SiteVisitService::class);
        $visit = $service->schedule($lead->id, $this->projectId(), $assignee->id, now()->addDay());

        try {
            $service->complete($visit, 'interested', '');
            $this->fail('expected 422');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        $service->complete($visit, 'interested', 'Liked the layout');
        $this->assertSame('completed', $visit->fresh()->status);
        // completed visit adds +25 score
        $this->assertGreaterThanOrEqual(25 + 15 + 20, $lead->fresh()->score);
    }

    public function test_tenant_isolation_leads(): void
    {
        $intake = app(LeadIntakeService::class);
        $intake->submit(['name' => 'Iso Test', 'phone' => '9876500009', 'project_id' => $this->projectId(), 'source' => 'manual'], 'manual');
        $this->withTenantContext('isoexec.demo@example.test');
        $this->assertSame(0, Lead::count());
    }
}
