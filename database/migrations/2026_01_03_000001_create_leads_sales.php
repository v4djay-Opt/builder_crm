<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P3: leads, contacts, submissions, dedupe, pipeline, assignment, follow-ups, visits.
 * Money in integer paise; phones normalized to E.164 (+original kept for provenance).
 * Every external submission stored once in lead_submissions — never silently dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->string('name', 150);
            $table->string('phone_e164', 20)->nullable();
            $table->string('phone_raw', 40)->nullable();
            $table->string('email', 190)->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->unique(['tenant_id', 'id'], 'contacts_tenant_id_unique');
            $table->index(['tenant_id', 'phone_e164'], 'contacts_tenant_phone');
            $table->index(['tenant_id', 'email'], 'contacts_tenant_email');
        });

        Schema::create('custom_field_definitions', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->unsignedTinyInteger('slot'); // 1..5
            $table->string('label', 80);
            $table->string('type', 10); // TEXT NUMBER SELECT DATE
            $table->json('options')->nullable();
            $table->boolean('enabled')->default(false);
            $table->string('validation', 190)->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->unique(['tenant_id', 'slot']);
        });

        Schema::create('pipeline_stages', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->string('name', 60);
            $table->string('system_key', 30)->nullable(); // new,contacted,qualified,visit_planned,visit_done,negotiation,booking_pending,won,lost — null = custom
            $table->unsignedSmallInteger('sort_order');
            $table->boolean('is_terminal')->default(false);
            $table->boolean('is_system')->default(false);
            $table->string('color', 9)->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->unique(['tenant_id', 'system_key'], 'stages_tenant_systemkey');
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('contact_id', 36);
            $table->char('project_id', 36)->nullable();
            $table->char('configuration_id', 36)->nullable();
            $table->char('owner_membership_id', 36)->nullable();
            $table->char('team_id', 36)->nullable();
            $table->char('stage_id', 36)->nullable();
            $table->string('source', 30); // meta google website referral walkin property_portal partner manual other
            $table->string('source_label', 80)->nullable();
            $table->string('status', 20)->default('open'); // open, unassigned, review, won, lost, invalid
            $table->string('priority', 10)->default('cold'); // hot warm cold
            $table->unsignedSmallInteger('score')->default(0);
            $table->json('score_reasons')->nullable();
            $table->unsignedBigInteger('budget_min_paise')->nullable();
            $table->unsignedBigInteger('budget_max_paise')->nullable();
            $table->string('purpose', 60)->nullable();
            $table->string('purchase_timeline', 60)->nullable();
            $table->string('location_preference', 120)->nullable();
            $table->json('custom_fields')->nullable(); // keyed by stable slot id — historical values preserved
            $table->timestamp('next_followup_at')->nullable();
            $table->string('lost_reason', 190)->nullable();
            $table->char('won_booking_id', 36)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->foreign(['tenant_id', 'contact_id'])->references(['tenant_id', 'id'])->on('contacts');
            $table->index(['tenant_id', 'status'], 'leads_tenant_status');
            $table->index(['tenant_id', 'owner_membership_id'], 'leads_tenant_owner');
            $table->index(['tenant_id', 'project_id'], 'leads_tenant_project');
            $table->index(['tenant_id', 'stage_id'], 'leads_tenant_stage');
            $table->index(['tenant_id', 'next_followup_at'], 'leads_tenant_nextfu');
        });

        Schema::create('lead_submissions', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('lead_id', 36)->nullable();
            $table->string('intake_channel', 30); // manual meta google website partner import api
            $table->string('external_id', 190)->nullable();
            $table->json('payload'); // immutable raw provenance
            $table->string('resolution', 30)->default('pending'); // pending, created, attached, needs_review, duplicate_merged
            $table->string('review_reason', 190)->nullable();
            $table->string('idempotency_key', 100)->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->index(['tenant_id', 'resolution'], 'submissions_tenant_resolution');
            $table->unique(['tenant_id', 'intake_channel', 'external_id'], 'submissions_external_unique');
        });

        Schema::create('duplicate_candidates', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('lead_id', 36);
            $table->char('submission_id', 36);
            $table->string('match_type', 30); // exact_phone exact_email fuzzy
            $table->string('status', 20)->default('open'); // open merged dismissed
            $table->char('reviewed_by', 36)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->index(['tenant_id', 'status'], 'dupes_tenant_status');
        });

        Schema::create('lead_activities', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('lead_id', 36);
            $table->char('actor_membership_id', 36)->nullable();
            $table->string('type', 40); // created stage_change assignment note call whatsapp email visit booking score
            $table->json('data')->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->index(['tenant_id', 'lead_id', 'created_at'], 'activities_lead_time');
        });

        Schema::create('assignment_rules', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('project_id', 36)->nullable();
            $table->char('team_id', 36)->nullable();
            $table->char('owner_membership_id', 36)->nullable(); // explicit mapped owner wins
            $table->string('source', 30)->nullable();
            $table->unsignedSmallInteger('priority')->default(100);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
        });

        Schema::create('round_robin_cursors', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->string('pool_key', 100); // project:<id> or team:<id> or tenant
            $table->char('last_membership_id', 36)->nullable();
            $table->unsignedBigInteger('counter')->default(0);
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->unique(['tenant_id', 'pool_key']);
        });

        Schema::create('follow_ups', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('lead_id', 36)->nullable();
            $table->char('customer_id', 36)->nullable();
            $table->char('assignee_membership_id', 36);
            $table->string('type', 20); // call whatsapp email meeting other
            $table->timestamp('due_at');
            $table->string('status', 20)->default('pending'); // pending completed cancelled
            $table->string('outcome', 40)->nullable();
            $table->text('remarks')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('reschedule_count')->default(0);
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->index(['tenant_id', 'assignee_membership_id', 'due_at'], 'fu_assignee_due');
            $table->index(['tenant_id', 'status', 'due_at'], 'fu_status_due');
        });

        Schema::create('follow_up_reschedules', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('follow_up_id', 36);
            $table->timestamp('old_due_at');
            $table->timestamp('new_due_at');
            $table->char('actor_membership_id', 36)->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
        });

        Schema::create('site_visits', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('lead_id', 36);
            $table->char('project_id', 36);
            $table->char('assignee_membership_id', 36);
            $table->string('status', 20)->default('proposed'); // proposed scheduled completed cancelled no_show
            $table->timestamp('scheduled_at')->nullable();
            $table->string('meeting_point', 190)->nullable();
            $table->text('notes')->nullable();
            $table->string('outcome', 60)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('reschedule_count')->default(0);
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->index(['tenant_id', 'lead_id'], 'visits_lead');
            $table->index(['tenant_id', 'assignee_membership_id', 'scheduled_at'], 'visits_assignee_when');
        });

        Schema::create('site_visit_reschedules', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('site_visit_id', 36);
            $table->timestamp('old_scheduled_at')->nullable();
            $table->timestamp('new_scheduled_at')->nullable();
            $table->string('reason', 190)->nullable();
            $table->char('actor_membership_id', 36)->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
        });
    }

    public function down(): void
    {
        foreach (['site_visit_reschedules', 'site_visits', 'follow_up_reschedules', 'follow_ups', 'round_robin_cursors', 'assignment_rules', 'lead_activities', 'duplicate_candidates', 'lead_submissions', 'leads', 'pipeline_stages', 'custom_field_definitions', 'contacts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
