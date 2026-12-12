<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\OutboxJob;
use App\Support\TenantContext;

/**
 * Transactional outbox: written inside the business transaction, dispatched
 * after commit by the scheduler-driven dispatcher. Event keys dedupe.
 */
class OutboxService
{
    public function push(string $jobClass, array $payload, ?string $eventKey = null, ?string $tenantId = null): void
    {
        $tenantId ??= app(TenantContext::class)->tenantId();
        $eventKey ??= $jobClass.':'.bin2hex(random_bytes(16));

        OutboxJob::firstOrCreate(
            ['event_key' => $eventKey],
            [
                'tenant_id' => $tenantId,
                'job_class' => $jobClass,
                'payload' => $payload,
                'status' => 'pending',
            ]
        );
    }

    /** Claim-and-dispatch pending events. Run by scheduler every minute. */
    public function dispatchPending(int $limit = 50): int
    {
        $owner = gethostname().':'.getmypid();
        $count = 0;

        $jobs = OutboxJob::where('status', 'pending')
            ->where('available_at', '<=', now())
            ->orderBy('available_at')
            ->limit($limit)
            ->get();

        foreach ($jobs as $outbox) {
            $claimed = OutboxJob::where('id', $outbox->id)
                ->where('status', 'pending')
                ->update(['status' => 'claimed', 'claimed_at' => now(), 'lease_owner' => $owner]);

            if (! $claimed) {
                continue;
            }

            try {
                $payload = $outbox->payload;
                $payload['_tenant_id'] = $outbox->tenant_id;
                dispatch(new $outbox->job_class($payload))->afterCommit();
                $outbox->update(['status' => 'dispatched']);
                $count++;
            } catch (\Throwable $e) {
                $outbox->increment('attempts');
                $outbox->update([
                    'status' => $outbox->attempts >= 5 ? 'failed' : 'pending',
                    'available_at' => now()->addSeconds(30 * $outbox->attempts),
                ]);
                report($e);
            }
        }

        return $count;
    }

    /** Recover claimed-but-never-dispatched rows (crashed worker). */
    public function recoverAbandoned(): int
    {
        return OutboxJob::where('status', 'claimed')
            ->where('claimed_at', '<', now()->subMinutes(10))
            ->update(['status' => 'pending', 'claimed_at' => null, 'lease_owner' => null]);
    }
}
