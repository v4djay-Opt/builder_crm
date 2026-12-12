<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** P6: channel partners, registrations, commissions, post-sales, construction, possession. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->string('company_name', 150);
            $table->string('contact_person', 150)->nullable();
            $table->string('phone_e164', 20)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('rera_number', 80)->nullable();
            $table->string('status', 20)->default('pending'); // pending active suspended archived
            $table->string('commission_kind', 10)->default('percent'); // percent fixed
            $table->unsignedBigInteger('commission_value'); // percent x100 or fixed paise
            $table->string('commission_base', 20)->default('agreed'); // agreed collected
            $table->unsignedInteger('attribution_window_days')->default(30);
            $table->json('project_ids')->nullable(); // permitted projects
            $table->char('user_id', 36)->nullable(); // portal login
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->unique(['tenant_id', 'id'], 'partners_tenant_id_unique');
        });

        Schema::create('partner_registrations', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('partner_id', 36);
            $table->char('lead_id', 36)->nullable();
            $table->char('project_id', 36)->nullable();
            $table->string('customer_name', 150);
            $table->string('customer_phone_e164', 20);
            $table->boolean('consent_confirmed')->default(false);
            $table->text('note')->nullable();
            $table->string('status', 20)->default('pending'); // pending accepted rejected conflict_review expired
            $table->string('rejection_reason', 190)->nullable();
            $table->char('reviewed_by', 36)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('partners');
            $table->index(['tenant_id', 'status'], 'preg_status');
        });

        Schema::create('partner_commissions', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('partner_id', 36);
            $table->char('booking_id', 36);
            $table->char('registration_id', 36)->nullable();
            $table->string('status', 20)->default('pending'); // pending eligible approved partially_paid paid cancelled
            $table->string('kind', 10);
            $table->unsignedBigInteger('rate_value'); // snapshot
            $table->unsignedBigInteger('base_amount_paise');
            $table->bigInteger('amount_paise');
            $table->bigInteger('paid_paise')->default(0);
            $table->string('adjustment_of_id', 36)->nullable();
            $table->char('approved_by', 36)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('partners');
            $table->index(['tenant_id', 'status'], 'pcomm_status');
        });

        Schema::create('partner_payouts', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('partner_id', 36);
            $table->char('commission_id', 36);
            $table->unsignedBigInteger('amount_paise');
            $table->string('reference', 120);
            $table->date('payout_date');
            $table->text('note')->nullable();
            $table->char('posted_by', 36);
            $table->timestamps();
            $table->foreign(['tenant_id', 'partner_id'])->references(['tenant_id', 'id'])->on('partners');
        });

        Schema::create('service_requests', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('customer_id', 36)->nullable();
            $table->char('booking_id', 36)->nullable();
            $table->string('type', 40);
            $table->string('subject', 150);
            $table->text('description')->nullable();
            $table->char('assignee_membership_id', 36)->nullable();
            $table->string('priority', 10)->default('medium');
            $table->string('status', 20)->default('open'); // open in_progress resolved closed reopened
            $table->timestamp('sla_due_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->index(['tenant_id', 'status'], 'sr_status');
        });

        Schema::create('service_request_activities', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('service_request_id', 36);
            $table->string('type', 30);
            $table->text('note')->nullable();
            $table->char('actor_membership_id', 36)->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
        });

        Schema::create('construction_milestones', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('project_id', 36);
            $table->char('tower_id', 36)->nullable();
            $table->string('milestone_key', 60);
            $table->string('label', 100);
            $table->date('planned_date')->nullable();
            $table->date('actual_date')->nullable();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->string('status', 20)->default('pending'); // pending in_progress completed approved delayed
            $table->text('notes')->nullable();
            $table->char('updated_by', 36)->nullable();
            $table->char('approved_by', 36)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->unique(['tenant_id', 'project_id', 'tower_id', 'milestone_key'], 'milestone_unique');
        });

        Schema::create('agreement_trackers', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('booking_id', 36);
            $table->string('status', 20)->default('not_started'); // not_started requested prepared signed verified
            $table->char('document_id', 36)->nullable();
            $table->date('signed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->foreign(['tenant_id', 'booking_id'])->references(['tenant_id', 'id'])->on('bookings');
            $table->unique(['tenant_id', 'booking_id'], 'agreement_booking_unique');
        });

        Schema::create('possession_checklists', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('booking_id', 36);
            $table->boolean('final_dues_cleared')->default(false);
            $table->boolean('kyc_complete')->default(false);
            $table->boolean('agreement_signed')->default(false);
            $table->boolean('inspection_done')->default(false);
            $table->boolean('documents_complete')->default(false);
            $table->string('status', 20)->default('pending'); // pending ready handed_over
            $table->date('handover_date')->nullable();
            $table->char('handover_by', 36)->nullable();
            $table->text('handover_note')->nullable();
            $table->string('exception_reason', 190)->nullable();
            $table->timestamps();
            $table->foreign(['tenant_id', 'booking_id'])->references(['tenant_id', 'id'])->on('bookings');
            $table->unique(['tenant_id', 'booking_id'], 'possession_booking_unique');
        });
    }

    public function down(): void
    {
        foreach (['possession_checklists', 'agreement_trackers', 'construction_milestones', 'service_request_activities', 'service_requests', 'partner_payouts', 'partner_commissions', 'partner_registrations', 'partners'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
