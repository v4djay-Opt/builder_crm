<?php

declare(strict_types=1);

namespace Tests\Feature\Integrations;

use App\Models\WebsiteApiKey;
use Tests\TestCase;

class WebsiteLeadApiTest extends TestCase
{
    public function test_website_api_creates_lead_with_valid_key_and_rejects_invalid(): void
    {
        foreach (range(1, 3) as $p) {
            $this->seedDemo($p);
        }
        $admin = $this->withTenantContext();
        $raw = 'wk_testkey123';
        $key = new WebsiteApiKey(['label' => 'test', 'key_hash' => hash('sha256', $raw), 'key_prefix' => substr($raw, 0, 10)]);
        $key->tenant_id = $admin->tenant_id;
        $key->save();

        // no token
        $this->postJson('/api/v1/leads', ['name' => 'Test Person'])->assertUnauthorized();
        // bad token
        $this->withHeader('Authorization', 'Bearer wrong')->postJson('/api/v1/leads', ['name' => 'Test Person'])->assertUnauthorized();

        // valid
        $response = $this->withHeader('Authorization', 'Bearer '.$raw)->postJson('/api/v1/leads', [
            'name' => 'Website Visitor', 'phone' => '9876501111', 'idempotency_key' => 'site-1',
        ]);
        $this->assertContains($response->status(), [201, 202]);
        $this->assertNotNull($response->json('lead_id'));

        // idempotent replay returns same lead
        $replay = $this->withHeader('Authorization', 'Bearer '.$raw)->postJson('/api/v1/leads', [
            'name' => 'Website Visitor', 'phone' => '9876501111', 'idempotency_key' => 'site-1',
        ]);
        $this->assertSame($response->json('lead_id'), $replay->json('lead_id'));

        // revoked key stops working
        $key->forceFill(['revoked_at' => now()])->save();
        $this->withHeader('Authorization', 'Bearer '.$raw)->postJson('/api/v1/leads', ['name' => 'X Person'])->assertUnauthorized();
    }
}
