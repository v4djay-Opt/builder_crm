<?php

declare(strict_types=1);

namespace App\Domain\Leads;

use App\Models\Lead;
use App\Models\PipelineStage;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Stage transitions with expected-version concurrency, scope validation,
 * terminal-state rules, audit/timeline append (docs/06).
 * - 'won' requires a linked approved booking, never drag-drop.
 * - 'lost' requires a reason. Reopen from lost requires reason (handled by caller permission).
 */
class StageTransitionService
{
    public function move(Lead $lead, string $toStageId, int $expectedVersion, ?string $lostReason = null, bool $isReopen = false): Lead
    {
        if ($lead->version !== $expectedVersion) {
            throw new ConflictHttpException('Lead was modified by someone else. Refresh and try again.');
        }

        $target = PipelineStage::findOrFail($toStageId);
        $current = $lead->stage;

        if ($target->system_key === 'won') {
            throw new HttpException(422, 'Booked/Won is set automatically when a booking is approved — it cannot be dragged.');
        }
        if ($current?->system_key === 'won') {
            throw new HttpException(422, 'Won leads are locked. Cancel the booking to reopen.');
        }
        if ($target->system_key === 'lost') {
            if (! $lostReason || trim($lostReason) === '') {
                throw new HttpException(422, 'A lost reason is mandatory.');
            }
        }
        if ($current?->system_key === 'lost' && ! $isReopen) {
            throw new HttpException(422, 'Reopening a lost lead requires the reopen action with a reason.');
        }

        $lead->forceFill([
            'stage_id' => $target->id,
            'status' => match ($target->system_key) {
                'lost' => 'lost',
                'won' => 'won',
                default => 'open',
            },
            'lost_reason' => $target->system_key === 'lost' ? trim((string) $lostReason) : null,
            'version' => $lead->version + 1,
        ])->save();

        LeadActivityService::record($lead->id, 'stage_change', [
            'from' => $current?->system_key ?? $current?->name,
            'to' => $target->system_key ?? $target->name,
            'lost_reason' => $lostReason,
            'reopen' => $isReopen,
        ]);

        app(ScoringService::class)->score($lead);

        return $lead->refresh();
    }

    public function reopen(Lead $lead, int $expectedVersion, string $reason): Lead
    {
        if (! $reason || trim($reason) === '') {
            throw new HttpException(422, 'A reopen reason is required.');
        }
        $newStage = PipelineStage::where('system_key', 'new')->firstOrFail();
        $result = $this->move($lead, $newStage->id, $expectedVersion, null, true);
        LeadActivityService::record($lead->id, 'reopened', ['reason' => $reason]);

        return $result;
    }
}
