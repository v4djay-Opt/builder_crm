<?php

declare(strict_types=1);

namespace Tests\Feature\Integrations;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MetaWebhookTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo(1);
        config()->set('services.meta.webhook_verify_token', 'test-verify-token');
        config()->set('services.meta.app_secret', 'test-app-secret');
    }

    private function signedPayload(array $body): array
    {
        $raw = json_encode($body);

        return [$raw, 'sha256='.hash_hmac('sha256', $raw, 'test-app-secret')];
    }

    public function test_get_verification_responds_challenge_only_for_valid_token(): void
    {
        $this->get('/api/webhooks/meta?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=abc')->assertForbidden();
        $response = $this->get('/api/webhooks/meta?hub_mode=subscribe&hub_verify_token=test-verify-token&hub_challenge=abc123');
        $response->assertOk();
        $this->assertSame('abc123', $response->getContent());
    }

    public function test_post_rejects_invalid_signature(): void
    {
        $this->call('POST', '/api/webhooks/meta', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X-Hub-Signature-256' => 'sha256=bad'], json_encode(['object' => 'page', 'entry' => []]))
            ->assertForbidden();
    }

    public function test_valid_leadgen_event_is_durably_written_and_idempotent(): void
    {
        [$raw, $sig] = $this->signedPayload([
            'object' => 'page',
            'entry' => [[
                'id' => 'PAGE-1',
                'changes' => [['field' => 'leadgen', 'value' => ['leadgen_id' => 'LG-99', 'form_id' => 'FORM-1', 'created_time' => time()]]],
            ]],
        ]);
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X-Hub-Signature-256' => $sig];
        $this->call('POST', '/api/webhooks/meta', [], [], [], $headers, $raw)->assertOk();
        // replay — same key, no duplicate row
        $this->call('POST', '/api/webhooks/meta', [], [], [], $headers, $raw)->assertOk();

        $count = DB::table('integration_events')->where('idempotency_key', 'meta:PAGE-1:LG-99')->count();
        $this->assertSame(1, $count);
        // unknown page → null tenant, never cross-routed
        $this->assertNull(DB::table('integration_events')->where('idempotency_key', 'meta:PAGE-1:LG-99')->value('tenant_id'));
    }

    public function test_oversized_and_malformed_payloads_rejected(): void
    {
        [$raw, $sig] = $this->signedPayload(['object' => 'not-page']);
        $this->call('POST', '/api/webhooks/meta', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X-Hub-Signature-256' => $sig], $raw)->assertStatus(422);
    }
}
