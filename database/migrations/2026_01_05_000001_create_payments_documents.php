<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P5: payment ledger, allocations, demands, receipts, reversals, documents.
 * Append-only ledger — reversal = linked compensating entry, never edit/delete.
 * Receipt numbers immutable sequential. All money integer paise.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('booking_id', 36);
            $table->string('kind', 20)->default('payment'); // payment reversal refund
            $table->bigInteger('amount_paise'); // positive for payment; reversal/refund negative
            $table->string('method', 20); // bank_transfer cheque cash other
            $table->date('payment_date');
            $table->string('reference', 120)->nullable();
            $table->text('remarks')->nullable();
            $table->char('reversal_of_id', 36)->nullable(); // links compensating entry
            $table->string('reversal_reason', 190)->nullable();
            $table->string('reversal_status', 20)->nullable(); // pending approved rejected (for reversal requests)
            $table->char('reversal_requested_by', 36)->nullable();
            $table->char('reversal_approved_by', 36)->nullable();
            $table->string('status', 20)->default('posted'); // posted reversed
            $table->char('posted_by_membership_id', 36);
            $table->string('idempotency_key', 100)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->foreign(['tenant_id', 'booking_id'])->references(['tenant_id', 'id'])->on('bookings');
            $table->unique(['tenant_id', 'id'], 'payments_tenant_id_unique');
            $table->index(['tenant_id', 'booking_id'], 'payments_booking');
            $table->index(['tenant_id', 'payment_date'], 'payments_date');
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('payment_id', 36);
            $table->char('instalment_id', 36)->nullable(); // null = unallocated credit
            $table->bigInteger('amount_paise');
            $table->timestamps();
            $table->foreign(['tenant_id', 'payment_id'])->references(['tenant_id', 'id'])->on('payments');
            $table->index(['tenant_id', 'instalment_id'], 'alloc_instalment');
        });

        Schema::create('demands', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('booking_id', 36);
            $table->char('instalment_id', 36)->nullable();
            $table->string('demand_number', 30);
            $table->unsignedBigInteger('amount_paise');
            $table->date('due_date');
            $table->string('status', 20)->default('active'); // active cancelled superseded
            $table->char('issued_by_membership_id', 36);
            $table->text('note')->nullable();
            $table->timestamps();
            $table->foreign(['tenant_id', 'booking_id'])->references(['tenant_id', 'id'])->on('bookings');
            $table->unique(['tenant_id', 'demand_number'], 'demands_number_unique');
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('payment_id', 36);
            $table->string('receipt_number', 30);
            $table->json('snapshot'); // immutable — customer, unit, amounts, words at issue time
            $table->string('pdf_path', 190)->nullable();
            $table->string('pdf_sha256', 64)->nullable();
            $table->string('status', 20)->default('final'); // final reversed_note_issued
            $table->char('issued_by_membership_id', 36);
            $table->timestamps();
            $table->foreign(['tenant_id', 'payment_id'])->references(['tenant_id', 'id'])->on('payments');
            $table->unique(['tenant_id', 'receipt_number'], 'receipts_number_unique');
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->string('entity_type', 30); // booking customer lead project unit
            $table->char('entity_id', 36);
            $table->string('kind', 40); // booking_form allotment_letter demand_letter receipt reversal_note agreement kyc other
            $table->string('title', 190);
            $table->string('file_path', 190);
            $table->string('sha256', 64);
            $table->unsignedBigInteger('size_bytes');
            $table->string('mime', 100);
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_draft')->default(false);
            $table->char('uploaded_by_membership_id', 36)->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants');
            $table->index(['tenant_id', 'entity_type', 'entity_id'], 'docs_entity');
        });
    }

    public function down(): void
    {
        foreach (['documents', 'receipts', 'demands', 'payment_allocations', 'payments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
