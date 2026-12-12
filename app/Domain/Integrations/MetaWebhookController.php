<?php

declare(strict_types=1);

namespace App\Domain\Integrations;

use App\Models\IntegrationEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Meta leadgen webhook (docs/10): GET verification, POST HMAC-SHA256 over raw bytes,
 * durable inbox write + idempotency in one transaction — never fetch external APIs here.
 */
class MetaWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $token = config('services.meta.webhook_verify_token');
        if (! $token || $request->query('hub_mode') !== 'subscribe' || ! hash_equals((string) $token, (string) $request->query('hub_verify_token', ''))) {
            return response('Forbidden', 403);
        }

        return response((string) $request->query('hub_challenge', ''), 200)->header('Content-Type', 'text/plain');
    }

    public function receive(Request $request): Response
    {
        $secret = config('services.meta.app_secret');
        if (! $secret) {
            return response('Webhook not configured', 503);
        }
        $raw = $request->getContent();
        if (strlen($raw) > 1024 * 1024) {
            return response('Payload too large', 413);
        }
        $signature = (string) $request->header('X-Hub-Signature-256', '');
        $expected = 'sha256='.hash_hmac('sha256', $raw, $secret);
        if (! hash_equals($expected, $signature)) {
            return response('Invalid signature', 403);
        }
        $body = json_decode($raw, true);
        if (! is_array($body) || ($body['object'] ?? null) !== 'page' || empty($body['entry'])) {
            return response('Bad payload', 422);
        }

        $written = 0;
        try {
            DB::transaction(function () use ($body, &$written) {
                foreach ($body['entry'] as $entry) {
                    $pageId = (string) ($entry['id'] ?? '');
                    foreach (($entry['changes'] ?? []) as $change) {
                        if (($change['field'] ?? null) !== 'leadgen') {
                            continue;
                        }
                        $value = $change['value'] ?? [];
                        $leadgenId = (string) ($value['leadgen_id'] ?? '');
                        if (! $pageId || ! $leadgenId) {
                            continue;
                        }
                        $key = 'meta:'.$pageId.':'.$leadgenId;
                        // resolve tenant from connected page only — unknown pages never cross-route
                        $page = DB::table('integration_pages')->where('provider', 'meta')->where('page_id', $pageId)->first();
                        $exists = DB::table('integration_events')->where('idempotency_key', $key)->exists();
                        if (! $exists) {
                            DB::table('integration_events')->insert([
                                'id' => (string) \Illuminate\Support\Str::uuid(),
                                'tenant_id' => $page?->tenant_id,
                                'provider' => 'meta',
                                'page_id' => $pageId,
                                'leadgen_id' => $leadgenId,
                                'idempotency_key' => $key,
                                'status' => 'queued',
                                'payload' => json_encode(['form_id' => $value['form_id'] ?? null, 'ad_id' => $value['ad_id'] ?? null, 'campaign_id' => $value['campaign_id'] ?? null, 'created_time' => $value['created_time'] ?? null]),
                                'is_fixture' => false,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                            $written++;
                        }
                    }
                }
            });
        } catch (\Throwable) {
            return response('Persistence failure', 500); // provider retries
        }

        return response('OK', 200);
    }
}
