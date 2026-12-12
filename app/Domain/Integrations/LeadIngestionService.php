<?php

declare(strict_types=1);

namespace App\Domain\Integrations;

use App\Domain\Leads\LeadIntakeService;
use App\Models\FormMapping;
use App\Models\IntegrationEvent;
use App\Models\IntegrationPage;
use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Claims integration events with a lease, normalizes provider submissions into the
 * shared intake pipeline. Live Meta fetching requires approved credentials — without
 * them, events carry fixture field_data (demo adapter, always flagged is_fixture).
 */
class LeadIngestionService
{
    public function processNext(int $limit = 10): int
    {
        $processed = 0;
        foreach (range(1, $limit) as $i) {
            $event = $this->claim();
            if (! $event) {
                break;
            }
            $this->process($event);
            $processed++;
        }

        return $processed;
    }

    private function claim(): ?IntegrationEvent
    {
        return DB::transaction(function () {
            $event = IntegrationEvent::withoutTenantScope()
                ->where('status', 'queued')
                ->where(fn ($q) => $q->whereNull('leased_until')->orWhere('leased_until', '<', now()))
                ->orderBy('created_at')
                ->lockForUpdate()
                ->first();
            if (! $event) {
                return null;
            }
            $event->forceFill(['status' => 'leased', 'leased_until' => now()->addMinutes(5), 'attempts' => $event->attempts + 1])->save();

            return $event;
        });
    }

    public function process(IntegrationEvent $event): void
    {
        // tenant unknown → dead with diagnostic, never cross-route
        if (! $event->tenant_id) {
            $event->forceFill(['status' => 'dead', 'error_code' => 'unknown_or_disconnected_page'])->save();

            return;
        }
        $tenant = Tenant::findOrFail($event->tenant_id);
        $membership = Membership::where('tenant_id', $tenant->id)->firstOrFail();
        app(TenantContext::class)->set($tenant, $membership, $membership->user);

        $fieldData = $event->payload['field_data'] ?? null;
        // Live mode: fetch from Graph API when the page has a token and Meta is configured.
        if (! $fieldData) {
            $page = IntegrationPage::withoutTenantScope()->where('provider', 'meta')->where('page_id', $event->page_id)->first();
            if (! $page?->page_token_encrypted || ! config('services.meta.app_id')) {
                $event->forceFill(['status' => 'dead', 'error_code' => 'auth_required_no_live_credentials'])->save();

                return;
            }
            try {
                $fieldData = $this->fetchLiveFieldData($event->leadgen_id, decrypt($page->page_token_encrypted));
                $payload = $event->payload ?? [];
                $payload['field_data'] = $fieldData;
                $event->forceFill(['payload' => $payload])->save();
            } catch (\Throwable $e) {
                // transient → requeue with backoff; attempts capped
                if ($event->attempts >= 5) {
                    $event->forceFill(['status' => 'dead', 'error_code' => 'fetch_failed'])->save();
                } else {
                    $event->forceFill(['status' => 'queued', 'leased_until' => now()->addSeconds(30 * $event->attempts)])->save();
                }

                return;
            }
        }

        // normalize without discarding originals
        $normalized = ['name' => null, 'phone' => null, 'email' => null];
        $extras = [];
        foreach ($fieldData as $field) {
            $key = $field['name'] ?? '';
            $value = is_array($field['values'] ?? null) ? implode(', ', $field['values']) : (string) ($field['values'] ?? '');
            if (in_array($key, ['full_name', 'name'], true)) {
                $normalized['name'] = $value;
            } elseif (in_array($key, ['phone_number', 'phone'], true)) {
                $normalized['phone'] = $value;
            } elseif ($key === 'email') {
                $normalized['email'] = $value;
            } else {
                $extras[$key] = $value;
            }
        }

        $formId = (string) ($event->payload['form_id'] ?? '');
        $mapping = FormMapping::withoutTenantScope()
            ->where('tenant_id', $event->tenant_id)->where('provider', $event->provider)
            ->where('form_id', $formId)->where('status', 'active')
            ->orderByDesc('version')->first();

        // apply custom-slot field map by provider question key
        $customFields = [];
        if ($mapping?->field_map) {
            foreach ($mapping->field_map as $sourceKey => $target) {
                if (isset($extras[$sourceKey]) && str_starts_with((string) $target, 'slot_')) {
                    $customFields[$target] = $extras[$sourceKey];
                    unset($extras[$sourceKey]);
                }
            }
        }
        if ($extras) {
            $customFields['additional_information'] = $extras; // never silently discarded
        }

        $submission = app(LeadIntakeService::class)->submit([
            'name' => $normalized['name'] ?? 'Unknown',
            'phone' => $normalized['phone'],
            'email' => $normalized['email'],
            'project_id' => $mapping?->project_id,
            'team_id' => $mapping?->team_id,
            'source' => $event->provider === 'meta' ? 'facebook' : $event->provider,
            'source_label' => $event->is_fixture ? 'Demo fixture' : ucfirst($event->provider).' lead ad',
            'custom_fields' => $customFields ?: null,
        ], $event->provider === 'meta' ? 'meta_lead_ad' : $event->provider, $event->leadgen_id, ['form_id' => $formId, 'field_data' => $fieldData], $event->idempotency_key);

        $event->forceFill([
            'status' => 'processed',
            'lead_id' => $submission->lead_id,
        ])->save();
    }

    /** Live Graph API fetch — requires approved Meta app credentials; untested without them. */
    private function fetchLiveFieldData(string $leadgenId, string $pageToken): array
    {
        $version = config('services.meta.graph_version', 'v21.0');
        $response = \Illuminate\Support\Facades\Http::withToken($pageToken)
            ->timeout(15)
            ->get("https://graph.facebook.com/{$version}/{$leadgenId}");
        if (! $response->successful()) {
            throw new \RuntimeException('Graph fetch failed: '.$response->status());
        }

        return $response->json('field_data') ?? [];
    }
}
