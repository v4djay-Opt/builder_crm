<?php

use Illuminate\Support\Facades\Route;

// /api/v1 — authenticated, same services and policies as the web UI.

// Meta leadgen webhook — no session/CSRF; HMAC-verified inside the controller.
Route::get('/webhooks/meta', [\App\Domain\Integrations\MetaWebhookController::class, 'verify'])->name('webhooks.meta.verify');
Route::post('/webhooks/meta', [\App\Domain\Integrations\MetaWebhookController::class, 'receive'])->name('webhooks.meta.receive');

// Website lead API — bearer token (website_api_keys), throttled.
Route::post('/v1/leads', [\App\Domain\Integrations\WebsiteLeadController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('api.leads.store');
