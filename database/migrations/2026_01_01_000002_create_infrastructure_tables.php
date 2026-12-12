<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36)->nullable();
            $table->char('actor_user_id', 36)->nullable();
            $table->char('actor_membership_id', 36)->nullable();
            $table->string('action', 80);
            $table->string('entity_type', 80)->nullable();
            $table->string('entity_id', 64)->nullable();
            $table->json('meta')->nullable();
            $table->string('outcome', 12)->default('ok'); // ok|denied|failed
            $table->string('reason', 190)->nullable();
            $table->string('request_id', 40)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at', 6)->useCurrent();
            $table->index(['tenant_id', 'created_at']);
            $table->index(['tenant_id', 'entity_type', 'entity_id']);
        });

        Schema::create('outbox_jobs', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36)->nullable();
            $table->string('event_key', 190)->unique();
            $table->string('job_class', 190);
            $table->json('payload');
            $table->string('status', 16)->default('pending'); // pending|claimed|dispatched|failed
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('available_at', 6)->useCurrent();
            $table->timestamp('claimed_at', 6)->nullable();
            $table->string('lease_owner', 64)->nullable();
            $table->timestamps(6);
            $table->index(['status', 'available_at']);
        });

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->string('key', 100);
            $table->string('body_hash', 64);
            $table->string('action', 80);
            $table->json('response')->nullable();
            $table->timestamps(6);
            $table->unique(['tenant_id', 'key', 'action']);
        });

        Schema::create('sequences', function (Blueprint $table) {
            $table->id();
            $table->char('tenant_id', 36);
            $table->string('name', 60);
            $table->string('scope_key', 80)->default('');
            $table->unsignedInteger('year')->default(0);
            $table->unsignedBigInteger('value')->default(0);
            $table->timestamps(6);
            $table->unique(['tenant_id', 'name', 'scope_key', 'year']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('membership_id', 36);
            $table->string('kind', 60);
            $table->string('severity', 12)->default('info'); // info|warning|critical
            $table->string('title', 190);
            $table->string('body', 500)->nullable();
            $table->string('link', 190)->nullable();
            $table->string('dedupe_key', 190)->nullable();
            $table->timestamp('read_at', 6)->nullable();
            $table->timestamps(6);
            $table->unique(['tenant_id', 'dedupe_key']);
            $table->index(['membership_id', 'read_at']);
            $table->index(['tenant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('sequences');
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('outbox_jobs');
        Schema::dropIfExists('audit_logs');
    }
};
