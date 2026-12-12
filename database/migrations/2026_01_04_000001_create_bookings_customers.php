<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P4: customers, KYC metadata, bookings, approvals, payment plan templates,
 * instalment schedules, cancellation workflow. Money integer paise, immutable snapshots.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('contact_id', 36);
            $table->char('lead_id', 36)->nullable();
            $table->char('owner_membership_id', 36)->nullable();
            $table->text('address')->nullable();
            $table->string('kyc_status', 20)->default('pending'); // pending partial verified
            $table->json('kyc_meta')->nullable(); // restricted metadata only — never full PAN/Aadhaar in clear beyond last4
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->unique(['tenant_id', 'id'], 'customers_tenant_id_unique');
            $table->index(['tenant_id', 'contact_id'], 'customers_contact');
        });

        Schema::create('customer_co_applicants', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('customer_id', 36);
            $table->string('name', 150);
            $table->string('relation', 60)->nullable();
            $table->string('phone_e164', 20)->nullable();
            $table->string('email', 190)->nullable();
            $table->timestamps();
            $table->foreign(['tenant_id', 'customer_id'])->references(['tenant_id', 'id'])->on('customers');
        });

        Schema::create('payment_plan_templates', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('project_id', 36)->nullable();
            $table->string('name', 100);
            $table->unsignedInteger('version')->default(1);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
        });

        Schema::create('payment_plan_template_items', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('template_id', 36);
            $table->string('label', 100); // e.g. Token, On Agreement, Plinth, Possession
            $table->string('kind', 10); // percent fixed
            $table->unsignedBigInteger('value'); // percent x100 (1250 = 12.5%) or fixed paise
            $table->string('due_rule', 30); // on_booking days_after_booking fixed_date construction_milestone
            $table->unsignedInteger('due_days')->nullable();
            $table->string('milestone_key', 60)->nullable();
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->index(['tenant_id', 'template_id'], 'ppti_template');
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('customer_id', 36);
            $table->char('unit_id', 36);
            $table->char('project_id', 36);
            $table->char('lead_id', 36)->nullable();
            $table->string('booking_number', 30)->nullable(); // unique sequence, issued on approval
            $table->string('status', 30)->default('draft'); // draft pending_approval booked completed rejected cancelled cancellation_requested
            // immutable commercial snapshot — never recomputed from mutable price versions
            $table->unsignedBigInteger('agreed_amount_paise');
            $table->unsignedBigInteger('base_price_paise');
            $table->bigInteger('discount_paise')->default(0);
            $table->string('discount_reason', 190)->nullable();
            $table->json('price_snapshot'); // components, areas, rates, quote version at approval time
            $table->char('price_version_id', 36)->nullable();
            $table->char('plan_template_id', 36)->nullable();
            $table->json('plan_snapshot')->nullable(); // template frozen at booking
            $table->string('idempotency_key', 100)->nullable();
            $table->char('created_by_membership_id', 36);
            $table->char('approved_by_membership_id', 36)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->string('rejection_reason', 190)->nullable();
            // cancellation
            $table->string('cancellation_reason', 190)->nullable();
            $table->char('cancellation_requested_by', 36)->nullable();
            $table->timestamp('cancellation_requested_at')->nullable();
            $table->char('cancellation_approved_by', 36)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->unique(['tenant_id', 'id'], 'bookings_tenant_id_unique');
            $table->unique(['tenant_id', 'booking_number'], 'bookings_number_unique');
            $table->index(['tenant_id', 'status'], 'bookings_tenant_status');
            $table->index(['tenant_id', 'unit_id'], 'bookings_tenant_unit');
        });

        Schema::create('booking_approvals', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('booking_id', 36);
            $table->string('action', 30); // submitted approved rejected cancellation_requested cancellation_approved
            $table->char('actor_membership_id', 36);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->foreign(['tenant_id', 'booking_id'])->references(['tenant_id', 'id'])->on('bookings');
        });

        Schema::create('instalments', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('booking_id', 36);
            $table->string('label', 100);
            $table->unsignedBigInteger('amount_paise');
            $table->date('due_date')->nullable(); // null until construction milestone triggers
            $table->string('due_rule', 30);
            $table->string('milestone_key', 60)->nullable();
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();
            $table->foreign(['tenant_id', 'booking_id'])->references(['tenant_id', 'id'])->on('bookings');
            $table->index(['tenant_id', 'booking_id', 'sort_order'], 'instalments_order');
            $table->index(['tenant_id', 'due_date'], 'instalments_due');
        });
    }

    public function down(): void
    {
        foreach (['instalments', 'booking_approvals', 'bookings', 'payment_plan_template_items', 'payment_plan_templates', 'customer_co_applicants', 'customers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
