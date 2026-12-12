<?php

declare(strict_types=1);

namespace App\Domain\Inventory;

use App\Models\Unit;
use App\Models\UnitHold;
use App\Models\UnitOccupancy;
use App\Models\UnitStatusHistory;
use App\Services\AuditService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Concurrency-safe unit state machine (docs/07). All mutations lock the unit row,
 * evaluate expired holds inside the lock, then mutate occupancy atomically.
 * Losers get 409 with fresh state. Never trust client versions alone.
 */
class InventoryService
{
    public const STATUSES = ['available', 'hold', 'blocked', 'booked', 'sold'];

    public function hold(string $unitId, ?string $leadId, ?string $customerId, int $minutes = 30): UnitHold
    {
        $minutes = max(5, min($minutes, 1440)); // clamp 5 min .. 24h

        return $this->withUnitLock($unitId, function (Unit $unit) use ($leadId, $customerId, $minutes) {
            $occupancy = $this->currentOccupancy($unit);

            if ($unit->status !== 'available' && ! ($unit->status === 'hold' && $occupancy === null)) {
                throw new ConflictHttpException("Unit is {$unit->status} and cannot be held.");
            }

            $ctx = app(TenantContext::class);
            $now = now();
            $hold = UnitHold::create([
                'unit_id' => $unit->id,
                'lead_id' => $leadId,
                'customer_id' => $customerId,
                'actor_membership_id' => $ctx->membership()?->id ?? 'system',
                'status' => 'active',
                'starts_at' => $now,
                'expires_at' => $now->copy()->addMinutes($minutes),
            ]);
            UnitOccupancy::create([
                'unit_id' => $unit->id,
                'kind' => 'HOLD',
                'hold_id' => $hold->id,
                'expires_at' => $hold->expires_at,
            ]);
            $this->transitionStatus($unit, 'hold', 'hold created');

            return $hold;
        });
    }

    public function release(string $unitId, string $reason = 'manual release'): void
    {
        $this->withUnitLock($unitId, function (Unit $unit) use ($reason) {
            if ($unit->status !== 'hold') {
                throw new ConflictHttpException("Unit is {$unit->status}; only held units can be released.");
            }
            $this->endActiveHold($unit, 'released', $reason);
            $this->transitionStatus($unit, 'available', $reason);
        });
    }

    public function block(string $unitId, string $reason): void
    {
        $this->withUnitLock($unitId, function (Unit $unit) use ($reason) {
            if (! in_array($unit->status, ['available'], true)) {
                throw new ConflictHttpException("Unit is {$unit->status}; only available units can be blocked.");
            }
            $this->transitionStatus($unit, 'blocked', $reason);
        });
    }

    public function unblock(string $unitId, string $reason): void
    {
        $this->withUnitLock($unitId, function (Unit $unit) use ($reason) {
            if ($unit->status !== 'blocked') {
                throw new ConflictHttpException("Unit is {$unit->status}; only blocked units can be unblocked.");
            }
            $this->transitionStatus($unit, 'available', $reason);
        });
    }

    /**
     * Convert an active hold into a booking occupancy, or book directly when policy allows.
     * Called by the booking service inside its own transaction — this method reuses the caller's.
     */
    public function occupyForBooking(Unit $unit, string $bookingId, ?string $convertingHoldId = null): void
    {
        $occupancy = $this->currentOccupancy($unit);
        if ($unit->status === 'hold') {
            $hold = $occupancy?->hold_id ? UnitHold::withoutTenantScope()->find($occupancy->hold_id) : null;
            if ($convertingHoldId && (! $hold || $hold->id !== $convertingHoldId)) {
                throw new ConflictHttpException('This unit is held by someone else.');
            }
            if ($hold) {
                $hold->forceFill(['status' => 'converted', 'ended_at' => now(), 'end_reason' => 'converted to booking'])->save();
            }
            UnitOccupancy::withoutTenantScope()->where('unit_id', $unit->id)->where('tenant_id', $unit->tenant_id)->delete();
        } elseif ($unit->status !== 'available') {
            throw new ConflictHttpException("Unit is {$unit->status} and cannot be booked.");
        }

        UnitOccupancy::create([
            'tenant_id' => $unit->tenant_id,
            'unit_id' => $unit->id,
            'kind' => 'BOOKING',
            'booking_id' => $bookingId,
        ]);
        $this->transitionStatus($unit, 'booked', 'booking approved');
    }

    /** Release unit after an approved cancellation. Sold units never auto-release. */
    public function releaseBookingOccupancy(Unit $unit, string $reason): void
    {
        if ($unit->status !== 'booked') {
            throw new ConflictHttpException("Unit is {$unit->status}; no booking occupancy to release.");
        }
        UnitOccupancy::withoutTenantScope()->where('unit_id', $unit->id)->where('tenant_id', $unit->tenant_id)->delete();
        $this->transitionStatus($unit, 'available', $reason);
    }

    /** Approved possession closing: booked -> sold. */
    public function markSold(Unit $unit, string $reason): void
    {
        if ($unit->status !== 'booked') {
            throw new ConflictHttpException("Unit is {$unit->status}; only booked units can close to sold.");
        }
        $this->transitionStatus($unit, 'sold', $reason);
    }

    /** Expire due holds — run by the scheduler every minute. */
    public function expireDueHolds(): int
    {
        $count = 0;
        $due = UnitHold::withoutTenantScope()
            ->where('status', 'active')
            ->where('expires_at', '<=', now())
            ->orderBy('expires_at')
            ->limit(100)
            ->get();

        foreach ($due as $hold) {
            try {
                $this->withUnitLock($hold->unit_id, function (Unit $unit) use ($hold, &$count) {
                    $hold->refresh();
                    if ($hold->status !== 'active') {
                        return;
                    }
                    $this->endActiveHold($unit, 'expired', 'hold expired');
                    if ($unit->status === 'hold') {
                        $this->transitionStatus($unit, 'available', 'hold expired');
                    }
                    $count++;
                }, $hold->tenant_id);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $count;
    }

    /**
     * Lock the unit row and run callback inside a transaction with deadlock retry.
     * Expired-hold evaluation happens inside the lock before any state judgment.
     */
    public function withUnitLock(string $unitId, callable $callback, ?string $tenantId = null, int $attempts = 3): mixed
    {
        $tenantId ??= app(TenantContext::class)->requireTenantId();

        for ($i = 0; $i < $attempts; $i++) {
            try {
                return DB::transaction(function () use ($unitId, $callback, $tenantId) {
                    $unit = Unit::withoutTenantScope()
                        ->where('tenant_id', $tenantId)
                        ->where('id', $unitId)
                        ->lockForUpdate()
                        ->first();
                    if (! $unit) {
                        throw new HttpException(404, 'Unit not found.');
                    }

                    $this->evaluateExpiry($unit);

                    return $callback($unit);
                });
            } catch (\Illuminate\Database\QueryException $e) {
                if (str_contains($e->getMessage(), 'Deadlock') && $i < $attempts - 1) {
                    usleep(20000 * ($i + 1));
                    continue;
                }
                throw $e;
            }
        }
    }

    /** Inside the unit lock: end any active hold whose expiry passed. */
    private function evaluateExpiry(Unit $unit): void
    {
        if ($unit->status !== 'hold') {
            return;
        }
        $occupancy = UnitOccupancy::withoutTenantScope()
            ->where('tenant_id', $unit->tenant_id)
            ->where('unit_id', $unit->id)
            ->where('kind', 'HOLD')
            ->first();
        if ($occupancy && $occupancy->expires_at && $occupancy->expires_at->isPast()) {
            $this->endActiveHold($unit, 'expired', 'hold expired');
            $this->transitionStatus($unit, 'available', 'hold expired');
        }
    }

    private function currentOccupancy(Unit $unit): ?UnitOccupancy
    {
        return UnitOccupancy::withoutTenantScope()
            ->where('tenant_id', $unit->tenant_id)
            ->where('unit_id', $unit->id)
            ->first();
    }

    private function endActiveHold(Unit $unit, string $status, string $reason): void
    {
        $occupancy = UnitOccupancy::withoutTenantScope()
            ->where('tenant_id', $unit->tenant_id)
            ->where('unit_id', $unit->id)
            ->where('kind', 'HOLD')
            ->first();
        if ($occupancy) {
            $hold = UnitHold::withoutTenantScope()->where('tenant_id', $unit->tenant_id)->find($occupancy->hold_id);
            if ($hold && $hold->status === 'active') {
                $hold->forceFill(['status' => $status, 'ended_at' => now(), 'end_reason' => $reason])->save();
            }
            $occupancy->delete();
        }
    }

    private function transitionStatus(Unit $unit, string $to, string $reason): void
    {
        $from = $unit->status;
        if ($from === $to) {
            return;
        }
        $unit->forceFill(['status' => $to, 'version' => $unit->version + 1])->save();
        UnitStatusHistory::create([
            'tenant_id' => $unit->tenant_id,
            'unit_id' => $unit->id,
            'from_status' => $from,
            'to_status' => $to,
            'actor_membership_id' => app(TenantContext::class)->membership()?->id,
            'reason' => $reason,
        ]);
    }
}
