<?php

declare(strict_types=1);

namespace Tests\Feature\Inventory;

use App\Domain\Inventory\InventoryService;
use App\Jobs\ExpireStaleHoldsJob;
use App\Models\Unit;
use App\Models\UnitHold;
use App\Models\UnitOccupancy;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    private InventoryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo(1);
        $this->seedDemo(2);
        $this->withTenantContext();
        $this->service = app(InventoryService::class);
    }

    private function availableUnit(): Unit
    {
        return Unit::where('status', 'available')->firstOrFail();
    }

    public function test_hold_then_release_cycle(): void
    {
        $unit = $this->availableUnit();

        $hold = $this->service->hold($unit->id, null, null, 30);

        $unit->refresh();
        $this->assertSame('hold', $unit->status);
        $this->assertSame(1, UnitOccupancy::where('unit_id', $unit->id)->where('kind', 'HOLD')->count());
        $this->assertSame('active', $hold->fresh()->status);

        $this->service->release($unit->id);
        $unit->refresh();
        $this->assertSame('available', $unit->status);
        $this->assertSame(0, UnitOccupancy::where('unit_id', $unit->id)->count());
        $this->assertSame('released', $hold->fresh()->status);
    }

    public function test_second_hold_on_held_unit_is_409(): void
    {
        $unit = $this->availableUnit();
        $this->service->hold($unit->id, null, null, 30);

        try {
            $this->service->hold($unit->id, null, null, 30);
            $this->fail('Expected 409 conflict');
        } catch (ConflictHttpException $e) {
            $this->assertStringContainsString('hold', $e->getMessage());
        }

        // exactly one occupancy row exists — unique key prevents double-hold at DB level
        $this->assertSame(1, UnitOccupancy::withoutTenantScope()->where('unit_id', $unit->id)->count());
    }

    public function test_hold_expiry_releases_unit(): void
    {
        $unit = $this->availableUnit();
        $hold = $this->service->hold($unit->id, null, null, 5);

        // simulate passage of time
        UnitHold::withoutTenantScope()->where('id', $hold->id)->update(['expires_at' => now()->subMinute()]);
        UnitOccupancy::withoutTenantScope()->where('unit_id', $unit->id)->update(['expires_at' => now()->subMinute()]);

        ExpireStaleHoldsJob::dispatchSync();

        $unit->refresh();
        $this->assertSame('available', $unit->status);
        $this->assertSame('expired', $hold->fresh()->status);
        $this->assertSame(0, UnitOccupancy::withoutTenantScope()->where('unit_id', $unit->id)->count());
    }

    public function test_expired_hold_does_not_block_new_hold_inside_lock(): void
    {
        $unit = $this->availableUnit();
        $hold = $this->service->hold($unit->id, null, null, 5);
        UnitHold::withoutTenantScope()->where('id', $hold->id)->update(['expires_at' => now()->subMinute()]);
        UnitOccupancy::withoutTenantScope()->where('unit_id', $unit->id)->update(['expires_at' => now()->subMinute()]);

        // expired-hold evaluation inside the lock means a new hold succeeds without waiting for the scheduler
        $newHold = $this->service->hold($unit->id, null, null, 30);
        $this->assertSame('active', $newHold->status);
        $this->assertSame('expired', $hold->fresh()->status);
    }

    public function test_block_and_unblock(): void
    {
        $unit = $this->availableUnit();
        $this->service->block($unit->id, 'mgmt hold');
        $this->assertSame('blocked', $unit->fresh()->status);

        // cannot hold a blocked unit
        $this->expectException(ConflictHttpException::class);
        try {
            $this->service->hold($unit->id, null, null, 30);
        } finally {
            $this->service->unblock($unit->id, 'release');
            $this->assertSame('available', $unit->fresh()->status);
        }
    }

    public function test_sold_units_never_auto_release(): void
    {
        $unit = $this->availableUnit();
        // simulate booking then sale
        $this->service->withUnitLock($unit->id, function (Unit $u) {
            $this->service->occupyForBooking($u, 'booking-test-1');
        });
        $this->assertSame('booked', $unit->fresh()->status);

        $this->service->withUnitLock($unit->id, function (Unit $u) {
            $this->service->markSold($u, 'registration done');
        });
        $this->assertSame('sold', $unit->fresh()->status);

        $this->expectException(ConflictHttpException::class);
        $this->service->withUnitLock($unit->id, function (Unit $u) {
            $this->service->releaseBookingOccupancy($u, 'cancellation');
        });
    }

    public function test_booking_release_returns_to_available(): void
    {
        $unit = $this->availableUnit();
        $this->service->withUnitLock($unit->id, function (Unit $u) {
            $this->service->occupyForBooking($u, 'booking-test-2');
        });
        $this->service->withUnitLock($unit->id, function (Unit $u) {
            $this->service->releaseBookingOccupancy($u, 'cancellation approved');
        });
        $this->assertSame('available', $unit->fresh()->status);
        $this->assertSame(0, UnitOccupancy::withoutTenantScope()->where('unit_id', $unit->id)->count());
    }

    public function test_hold_converts_to_booking_occupancy(): void
    {
        $unit = $this->availableUnit();
        $hold = $this->service->hold($unit->id, null, null, 30);

        $this->service->withUnitLock($unit->id, function (Unit $u) use ($hold) {
            $this->service->occupyForBooking($u, 'booking-test-3', $hold->id);
        });

        $unit->refresh();
        $this->assertSame('booked', $unit->status);
        $this->assertSame('converted', $hold->fresh()->status);
        $occ = UnitOccupancy::withoutTenantScope()->where('unit_id', $unit->id)->sole();
        $this->assertSame('BOOKING', $occ->kind);
    }

    public function test_status_history_is_written(): void
    {
        $unit = $this->availableUnit();
        $this->service->hold($unit->id, null, null, 30);
        $history = \App\Models\UnitStatusHistory::query()->where('unit_id', $unit->id)->orderBy('created_at')->get();
        $this->assertGreaterThanOrEqual(1, $history->count());
        $this->assertSame('hold', $history->last()->to_status);
    }

    public function test_tenant_isolation_of_units(): void
    {
        // isolation tenant sees no main-tenant units through HTTP
        $this->withTenantContext('isoexec.demo@example.test');
        $this->assertSame(0, Unit::count());
    }
}
