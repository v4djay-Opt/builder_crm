<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->string('code', 30);
            $table->string('name', 150);
            $table->string('slug', 160);
            $table->string('developer', 150)->nullable();
            $table->string('status', 20)->default('draft'); // draft|active|completed|archived
            $table->string('rera_number', 80)->nullable();
            $table->date('launch_date')->nullable();
            $table->date('possession_date')->nullable();
            $table->string('address', 300)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('description')->nullable();
            $table->json('amenities')->nullable();
            $table->json('labels')->nullable(); // tower/level labels e.g. {"tower":"Tower","level":"Floor"}
            $table->unsignedInteger('version')->default(1);
            $table->timestamps(6);
            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'code']);
            $table->unique(['tenant_id', 'slug']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('membership_projects', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('membership_id', 36);
            $table->char('project_id', 36);
            $table->timestamps(6);
            $table->unique(['membership_id', 'project_id']);
            $table->foreign(['tenant_id', 'membership_id'])->references(['tenant_id', 'id'])->on('memberships')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'project_id'])->references(['tenant_id', 'id'])->on('projects')->cascadeOnDelete();
            $table->index(['tenant_id', 'project_id']);
        });

        Schema::create('towers', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('project_id', 36);
            $table->string('name', 60);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps(6);
            $table->unique(['tenant_id', 'id']);
            $table->unique(['project_id', 'name']);
            $table->foreign(['tenant_id', 'project_id'])->references(['tenant_id', 'id'])->on('projects')->cascadeOnDelete();
        });

        Schema::create('floors', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('tower_id', 36);
            $table->string('name', 60);
            $table->smallInteger('level_number')->default(0);
            $table->timestamps(6);
            $table->unique(['tenant_id', 'id']);
            $table->unique(['tower_id', 'name']);
            $table->foreign(['tenant_id', 'tower_id'])->references(['tenant_id', 'id'])->on('towers')->cascadeOnDelete();
        });

        Schema::create('configurations', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('project_id', 36);
            $table->string('name', 60); // 2 BHK, 3 BHK, Plot, Office…
            $table->string('type', 20)->default('residential'); // residential|commercial|plot
            $table->decimal('carpet_area', 10, 2)->nullable();
            $table->decimal('built_up_area', 10, 2)->nullable();
            $table->decimal('super_area', 10, 2)->nullable();
            $table->string('area_unit', 10)->default('sq.ft');
            $table->timestamps(6);
            $table->unique(['tenant_id', 'id']);
            $table->unique(['project_id', 'name']);
            $table->foreign(['tenant_id', 'project_id'])->references(['tenant_id', 'id'])->on('projects')->cascadeOnDelete();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('project_id', 36);
            $table->char('tower_id', 36);
            $table->char('floor_id', 36);
            $table->char('configuration_id', 36)->nullable();
            $table->string('unit_number', 40);
            $table->string('status', 12)->default('available'); // available|hold|blocked|booked|sold
            $table->decimal('carpet_area', 10, 2)->nullable();
            $table->decimal('super_area', 10, 2)->nullable();
            $table->string('facing', 40)->nullable();
            $table->json('attributes')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps(6);
            $table->unique(['tenant_id', 'id']);
            $table->unique(['project_id', 'tower_id', 'unit_number']);
            $table->index(['tenant_id', 'project_id', 'status']);
            $table->foreign(['tenant_id', 'project_id'])->references(['tenant_id', 'id'])->on('projects');
            $table->foreign(['tenant_id', 'tower_id'])->references(['tenant_id', 'id'])->on('towers');
            $table->foreign(['tenant_id', 'floor_id'])->references(['tenant_id', 'id'])->on('floors');
        });

        Schema::create('unit_price_versions', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('unit_id', 36);
            $table->bigInteger('base_amount_paise');
            $table->bigInteger('plc_paise')->default(0);
            $table->bigInteger('parking_paise')->default(0);
            $table->bigInteger('other_charges_paise')->default(0);
            $table->decimal('rate_per_area', 12, 2)->nullable();
            $table->timestamp('effective_at', 6);
            $table->char('actor_membership_id', 36)->nullable();
            $table->string('source', 40)->default('manual');
            $table->timestamps(6);
            $table->unique(['tenant_id', 'id']);
            $table->index(['unit_id', 'effective_at']);
            $table->foreign(['tenant_id', 'unit_id'])->references(['tenant_id', 'id'])->on('units')->cascadeOnDelete();
        });

        // Exactly one active occupancy (hold or booking) per unit — MySQL has no partial indexes.
        Schema::create('unit_occupancies', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('unit_id', 36);
            $table->string('kind', 8); // HOLD|BOOKING
            $table->char('hold_id', 36)->nullable();
            $table->char('booking_id', 36)->nullable();
            $table->timestamp('expires_at', 6)->nullable();
            $table->timestamps(6);
            $table->unique(['tenant_id', 'unit_id']);
            $table->foreign(['tenant_id', 'unit_id'])->references(['tenant_id', 'id'])->on('units');
        });

        Schema::create('unit_holds', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('unit_id', 36);
            $table->char('lead_id', 36)->nullable();
            $table->char('customer_id', 36)->nullable();
            $table->char('actor_membership_id', 36);
            $table->string('status', 12)->default('active'); // active|released|expired|converted
            $table->timestamp('starts_at', 6);
            $table->timestamp('expires_at', 6);
            $table->timestamp('ended_at', 6)->nullable();
            $table->string('end_reason', 60)->nullable();
            $table->timestamps(6);
            $table->index(['tenant_id', 'unit_id', 'status']);
            $table->index(['tenant_id', 'expires_at', 'status']);
            $table->foreign(['tenant_id', 'unit_id'])->references(['tenant_id', 'id'])->on('units');
        });

        Schema::create('unit_status_history', function (Blueprint $table) {
            $table->char('id', 36)->primary();
            $table->char('tenant_id', 36);
            $table->char('unit_id', 36);
            $table->string('from_status', 12)->nullable();
            $table->string('to_status', 12);
            $table->char('actor_membership_id', 36)->nullable();
            $table->string('reason', 190)->nullable();
            $table->timestamp('created_at', 6)->useCurrent();
            $table->index(['tenant_id', 'unit_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_status_history');
        Schema::dropIfExists('unit_holds');
        Schema::dropIfExists('unit_occupancies');
        Schema::dropIfExists('unit_price_versions');
        Schema::dropIfExists('units');
        Schema::dropIfExists('configurations');
        Schema::dropIfExists('floors');
        Schema::dropIfExists('towers');
        Schema::dropIfExists('membership_projects');
        Schema::dropIfExists('projects');
    }
};
