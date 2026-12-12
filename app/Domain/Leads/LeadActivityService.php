<?php

declare(strict_types=1);

namespace App\Domain\Leads;

use App\Models\LeadActivity;
use App\Support\TenantContext;

class LeadActivityService
{
    public static function record(string $leadId, string $type, array $data = []): LeadActivity
    {
        $activity = new LeadActivity([
            'lead_id' => $leadId,
            'type' => $type,
            'data' => $data,
            'actor_membership_id' => app(TenantContext::class)->membership()?->id,
        ]);
        $activity->tenant_id = app(TenantContext::class)->requireTenantId();
        $activity->save();

        return $activity;
    }
}
