<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Support\TenantContext;

class AuditService
{
    /**
     * Append-only audit. Values in $meta must already be redacted by callers;
     * this service additionally strips common secret keys defensively.
     */
    public function record(string $action, ?string $entityType = null, ?string $entityId = null, array $meta = [], string $outcome = 'ok', ?string $reason = null): void
    {
        $ctx = app(TenantContext::class);
        $meta = $this->redact($meta);

        AuditLog::create([
            'tenant_id' => $ctx->tenantId(),
            'actor_user_id' => $ctx->user()?->id,
            'actor_membership_id' => $ctx->membership()?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'meta' => $meta ?: null,
            'outcome' => $outcome,
            'reason' => $reason,
            'request_id' => request()?->attributes->get('request_id'),
            'ip' => request()?->ip(),
        ]);
    }

    private function redact(array $meta): array
    {
        $secretKeys = ['password', 'token', 'secret', 'key', 'authorization', 'credential'];
        array_walk_recursive($meta, function (&$value, $key) use ($secretKeys) {
            foreach ($secretKeys as $s) {
                if (is_string($key) && stripos($key, $s) !== false) {
                    $value = '[redacted]';
                }
            }
        });

        return $meta;
    }
}
