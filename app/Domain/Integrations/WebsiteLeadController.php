<?php

declare(strict_types=1);

namespace App\Domain\Integrations;

use App\Domain\Leads\LeadIntakeService;
use App\Models\Membership;
use App\Models\WebsiteApiKey;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Token-authenticated website lead API (docs/11). Keys are sha256-hashed; raw shown once. */
class WebsiteLeadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $token = (string) $request->bearerToken();
        if (! $token) {
            return response()->json(['error' => 'missing bearer token'], 401);
        }
        $key = WebsiteApiKey::withoutTenantScope()->where('key_hash', hash('sha256', $token))->whereNull('revoked_at')->first();
        if (! $key) {
            return response()->json(['error' => 'invalid or revoked key'], 401);
        }
        $key->forceFill(['last_used_at' => now()])->save();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'project_id' => ['nullable', 'string', 'max:36'],
            'source_label' => ['nullable', 'string', 'max:150'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'custom_fields' => ['nullable', 'array'],
        ]);

        $membership = Membership::where('tenant_id', $key->tenant_id)->firstOrFail();
        app(TenantContext::class)->set(\App\Models\Tenant::findOrFail($key->tenant_id), $membership, $membership->user);

        $submission = app(LeadIntakeService::class)->submit([
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'project_id' => $validated['project_id'] ?? $key->project_id,
            'source' => 'website',
            'source_label' => $validated['source_label'] ?? 'Website form',
            'custom_fields' => $validated['custom_fields'] ?? null,
        ], 'website_api', null, $validated, $validated['idempotency_key'] ?? null);

        return response()->json([
            'status' => $submission->resolution,
            'lead_id' => $submission->lead_id,
        ], $submission->resolution === 'needs_review' ? 202 : 201);
    }
}
