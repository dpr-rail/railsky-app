<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB command reasons — predefined list per Ril 436.
 * Global records (tenant_id = null) are standard; tenant_id records are tenant overrides.
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_command_reasons', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('reason_number', 10);        // "1", "10", "20" etc.
            $table->text('reason_text');                // German description from Ril 436
            $table->enum('speed_type', ['auf_sicht', 'fixed_km', 'variable'])->nullable(); // null = no pre-fill
            $table->unsignedSmallInteger('speed_kmh')->nullable();  // only for fixed_km
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_command_reasons');
    }
};
