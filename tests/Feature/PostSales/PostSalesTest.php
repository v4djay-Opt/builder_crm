<?php

declare(strict_types=1);

namespace Tests\Feature\PostSales;

use App\Domain\PostSales\PostSalesService;
use App\Models\Booking;
use App\Models\ConstructionMilestone;
use App\Models\Instalment;
use App\Models\Membership;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PostSalesTest extends TestCase
{
    private PostSalesService $service;
    private Membership $admin;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (range(1, 5) as $p) {
            $this->seedDemo($p);
        }
        $this->admin = $this->withTenantContext();
        $this->service = app(PostSalesService::class);
    }

    public function test_service_request_state_machine(): void
    {
        $sr = $this->service->createRequest([
            'type' => 'complaint', 'subject' => 'Water leakage in bathroom', 'booking_id' => Booking::firstOrFail()->id,
        ], $this->admin->id);

        $this->service->transitionRequest($sr, 'in_progress', $this->admin->id);
        $this->service->transitionRequest($sr->fresh(), 'resolved', $this->admin->id);
        // invalid: resolved → open directly
        try {
            $this->service->transitionRequest($sr->fresh(), 'open', $this->admin->id);
            $this->fail('expected 422');
        } catch (HttpException $e) {
        }
        $this->service->transitionRequest($sr->fresh(), 'reopened', $this->admin->id);
        $this->assertSame('reopened', $sr->fresh()->status);
    }

    public function test_milestone_approval_releases_instalment_due_dates(): void
    {
        $booking = Booking::where('status', 'booked')->whereHas('instalments', fn ($q) => $q->where('due_rule', 'construction_milestone')->whereNull('due_date'))->firstOrFail();
        $milestone = new ConstructionMilestone([
            'project_id' => $booking->project_id,
            'milestone_key' => 'plinth',
            'label' => 'Plinth Completion',
            'planned_date' => now()->subDays(5)->toDateString(),
            'status' => 'in_progress',
        ]);
        $milestone->tenant_id = $booking->tenant_id;
        $milestone->save();

        $released = $this->service->approveMilestone($milestone, $this->admin->id);
        $this->assertGreaterThan(0, $released);
        $remaining = Instalment::where('booking_id', $booking->id)->where('milestone_key', 'plinth')->whereNull('due_date')->count();
        $this->assertSame(0, $remaining);
    }

    public function test_possession_blocked_until_checklist_complete(): void
    {
        $booking = Booking::where('status', 'booked')->firstOrFail();
        $checklist = $this->service->checklistFor($booking);

        try {
            $this->service->handover($checklist, $this->admin->id, null);
            $this->fail('expected 422');
        } catch (HttpException $e) {
            $this->assertStringContainsString('Checklist incomplete', $e->getMessage());
        }
    }

    public function test_handover_with_exception_and_unit_closes_sold(): void
    {
        $booking = Booking::where('status', 'booked')->firstOrFail();
        $checklist = $this->service->checklistFor($booking);

        $this->service->handover($checklist, $this->admin->id, 'Handover with management exception', 'Customer travelling — documented exception');
        $this->assertSame('handed_over', $checklist->fresh()->status);
        $this->assertSame('completed', $booking->fresh()->status);
        $this->assertSame('sold', $booking->unit->fresh()->status);
    }
}
