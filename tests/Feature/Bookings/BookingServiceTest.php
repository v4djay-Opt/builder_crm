<?php

declare(strict_types=1);

namespace Tests\Feature\Bookings;

use App\Domain\Bookings\BookingService;
use App\Models\Booking;
use App\Models\Lead;
use App\Models\Membership;
use App\Models\Unit;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class BookingServiceTest extends TestCase
{
    private BookingService $service;
    private Membership $admin;
    private Membership $head;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo(1);
        $this->seedDemo(2);
        $this->seedDemo(3);
        $this->admin = $this->withTenantContext('admin.demo@example.test');
        $this->head = Membership::whereHas('user', fn ($q) => $q->where('email', 'head1.demo@example.test'))->firstOrFail();
        $this->service = app(BookingService::class);
    }

    private function draftFor(Unit $unit): Booking
    {
        $lead = Lead::whereNotNull('project_id')->first();
        if (! $lead) {
            $this->seedDemo(3);
            $lead = Lead::firstOrFail();
        }

        return $this->service->createDraft([
            'unit_id' => $unit->id,
            'lead_id' => $lead->id,
            'contact_id' => $lead->contact_id,
        ], $this->admin->id);
    }

    public function test_draft_snapshots_price_and_approval_books_unit(): void
    {
        $unit = Unit::where('status', 'available')->firstOrFail();
        $booking = $this->draftFor($unit);

        $this->assertSame('draft', $booking->status);
        $this->assertNotEmpty($booking->price_snapshot);
        $this->assertSame($booking->base_price_paise - $booking->discount_paise, $booking->agreed_amount_paise);

        $this->service->submitForApproval($booking, $this->admin->id);
        $this->service->approve($booking, $this->head->id);

        $booking->refresh();
        $this->assertSame('booked', $booking->status);
        $this->assertNotNull($booking->booking_number);
        $this->assertSame('booked', $unit->fresh()->status);

        // lead is won through the booking
        $lead = $booking->lead->fresh();
        $this->assertSame('won', $lead->status);
        $this->assertSame($booking->id, $lead->won_booking_id);
    }

    public function test_self_approval_rejected(): void
    {
        $unit = Unit::where('status', 'available')->firstOrFail();
        $booking = $this->draftFor($unit);
        $this->service->submitForApproval($booking, $this->admin->id);

        $this->expectException(HttpException::class);
        $this->service->approve($booking, $this->admin->id);
    }

    public function test_two_bookings_same_unit_only_one_approved(): void
    {
        $unit = Unit::where('status', 'available')->firstOrFail();
        $b1 = $this->draftFor($unit);
        $b2 = $this->draftFor($unit);
        $this->service->submitForApproval($b1, $this->admin->id);
        $this->service->submitForApproval($b2, $this->admin->id);

        $this->service->approve($b1, $this->head->id);
        $this->assertSame('booked', $b1->fresh()->status);

        try {
            $this->service->approve($b2->fresh(), $this->head->id);
            $this->fail('expected conflict');
        } catch (ConflictHttpException $e) {
            $this->assertStringContainsString('booked', $e->getMessage());
        }
        // exactly one booking occupancy
        $this->assertSame(1, \App\Models\UnitOccupancy::withoutTenantScope()->where('unit_id', $unit->id)->count());
    }

    public function test_price_change_between_draft_and_approval_requires_requote(): void
    {
        $unit = Unit::where('status', 'available')->firstOrFail();
        $booking = $this->draftFor($unit);
        $this->service->submitForApproval($booking, $this->admin->id);

        // someone publishes a new price version meanwhile
        $pv = new \App\Models\UnitPriceVersion([
            'unit_id' => $unit->id,
            'base_amount_paise' => $booking->base_price_paise + 100000,
            'effective_at' => now()->addSecond(),
            'source' => 'revision',
        ]);
        $pv->tenant_id = $unit->tenant_id;
        $pv->save();
        \Illuminate\Support\Facades\DB::table('unit_price_versions')->where('id', $pv->id)->update(['effective_at' => now()->subSecond()]);

        $this->expectException(ConflictHttpException::class);
        $this->service->approve($booking, $this->head->id);
    }

    public function test_schedule_sums_exactly_with_rounding_in_last(): void
    {
        $items = [
            ['label' => 'Token', 'kind' => 'percent', 'value' => 1000, 'due_rule' => 'on_booking', 'sort_order' => 1],
            ['label' => 'Agreement', 'kind' => 'percent', 'value' => 2000, 'due_rule' => 'days_after_booking', 'due_days' => 30, 'sort_order' => 2],
            ['label' => 'Balance', 'kind' => 'percent', 'value' => 7000, 'due_rule' => 'construction_milestone', 'milestone_key' => 'possession', 'sort_order' => 3],
        ];
        $schedule = $this->service->buildSchedule($items, 123456789, \Carbon\CarbonImmutable::now());
        $this->assertSame(123456789, array_sum(array_column($schedule, 'amount_paise')));
        $this->assertNull($schedule[2]['due_date'], 'milestone instalments have no date until triggered');
        $this->assertNotNull($schedule[0]['due_date']);
    }

    public function test_cancellation_workflow_releases_unit_and_reopens_lead(): void
    {
        $unit = Unit::where('status', 'available')->firstOrFail();
        $booking = $this->draftFor($unit);
        $this->service->submitForApproval($booking, $this->admin->id);
        $this->service->approve($booking, $this->head->id);

        $this->service->requestCancellation($booking->fresh(), $this->admin->id, 'Customer financing fell through');

        // unit NOT released yet
        $this->assertSame('booked', $unit->fresh()->status);

        // self-approval of cancellation banned
        try {
            $this->service->approveCancellation($booking->fresh(), $this->admin->id);
            $this->fail('expected 422');
        } catch (HttpException $e) {
        }

        $this->service->approveCancellation($booking->fresh(), $this->head->id);
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('available', $unit->fresh()->status);
        $this->assertSame('open', $booking->lead->fresh()->status);

        // original booking preserved
        $this->assertNotNull(Booking::find($booking->id));
    }

    public function test_idempotency_key_returns_same_draft(): void
    {
        $unit = Unit::where('status', 'available')->firstOrFail();
        $lead = Lead::firstOrFail();
        $data = ['unit_id' => $unit->id, 'lead_id' => $lead->id, 'contact_id' => $lead->contact_id, 'idempotency_key' => 'test-key-1'];
        $first = $this->service->createDraft($data, $this->admin->id);
        $second = $this->service->createDraft($data, $this->admin->id);
        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Booking::where('idempotency_key', 'test-key-1')->count());
    }
}
