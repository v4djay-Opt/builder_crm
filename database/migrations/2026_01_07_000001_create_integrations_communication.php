<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** P7+P8: integrations, communication, automation (docs/10-13). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_connections', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36)->index();
            $table->string('provider', 30); // meta | google | website
            $table->string('status', 30)->default('UNCONFIGURED');
            $table->string('external_account_id')->nullable();
            $table->text('credentials_encrypted')->nullable(); // never exposed to browser
            $table->json('granted_scopes')->nullable();
            $table->timestamp('token_checked_at')->nullable();
            $table->timestamp('last_health_check_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'provider', 'external_account_id'], 'ic_tenant_provider_acct_unique');
        });

        Schema::create('integration_pages', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36)->index();
            $table->char('connection_id', 36)->index();
            $table->string('provider', 30);
            $table->string('page_id'); // provider IDs are strings
            $table->string('name')->nullable();
            $table->string('subscription_status', 30)->default('none');
            $table->string('status', 30)->default('CONNECTED_UNVERIFIED');
            $table->text('page_token_encrypted')->nullable();
            $table->timestamp('last_health_check_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'page_id']);
        });

        Schema::create('form_mappings', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36)->index();
            $table->char('page_row_id', 36)->nullable();
            $table->string('provider', 30);
            $table->string('form_id');
            $table->string('form_name')->nullable();
            $table->char('project_id', 36)->nullable();
            $table->char('team_id', 36)->nullable();
            $table->string('assignment_policy', 40)->default('round_robin');
            $table->unsignedInteger('version')->default(1);
            $table->json('field_map')->nullable(); // source key => target field/slot
            $table->string('status', 20)->default('active'); // active | discovered | archived
            $table->timestamps();
            $table->unique(['tenant_id', 'provider', 'form_id', 'version'], 'fm_tenant_form_version_unique');
        });

        // durable webhook inbox: idempotency + retry state, written in the webhook transaction
        Schema::create('integration_events', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36)->nullable()->index();
            $table->string('provider', 30);
            $table->string('page_id')->nullable();
            $table->string('leadgen_id')->nullable();
            $table->string('idempotency_key')->unique();
            $table->string('status', 20)->default('queued'); // queued | leased | processed | dead | duplicate
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('leased_until')->nullable();
            $table->json('payload')->nullable();
            $table->string('error_code')->nullable();
            $table->char('lead_id', 36)->nullable();
            $table->boolean('is_fixture')->default(false); // demo adapter events are always marked
            $table->timestamps();
            $table->index(['status', 'leased_until']);
        });

        Schema::create('website_api_keys', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36)->index();
            $table->string('label');
            $table->string('key_hash', 64)->unique(); // sha256 of key; raw key shown once
            $table->string('key_prefix', 12);
            $table->char('project_id', 36)->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('automation_rules', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36)->index();
            $table->string('name');
            $table->string('trigger', 40); // lead.created | lead.stage_changed | followup.overdue | payment.posted
            $table->json('conditions')->nullable();
            $table->string('action', 40); // create_followup | assign_owner | notify | mark_priority
            $table->json('action_config')->nullable();
            $table->boolean('enabled')->default(true);
            $table->unsignedInteger('run_count')->default(0);
            $table->timestamps();
        });

        Schema::create('automation_runs', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36)->index();
            $table->char('rule_id', 36)->index();
            $table->string('subject_type', 40);
            $table->char('subject_id', 36);
            $table->string('result', 20);
            $table->text('detail')->nullable();
            $table->timestamps();
            $table->unique(['rule_id', 'subject_type', 'subject_id']);
        });

        Schema::create('communication_logs', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36)->index();
            $table->string('channel', 20); // email | whatsapp_click | call_click | push
            $table->string('subject_type', 40)->nullable();
            $table->char('subject_id', 36)->nullable();
            $table->string('recipient')->nullable();
            $table->string('template_key')->nullable();
            $table->string('status', 20)->default('queued'); // queued | sent | failed | clicked
            $table->text('detail')->nullable();
            $table->char('initiated_by', 36)->nullable();
            $table->timestamps();
        });

        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36)->index();
            $table->char('membership_id', 36)->index();
            $table->text('endpoint');
            $table->string('p256dh');
            $table->string('auth');
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['push_subscriptions', 'communication_logs', 'automation_runs', 'automation_rules', 'website_api_keys', 'integration_events', 'form_mappings', 'integration_pages', 'integration_connections'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
