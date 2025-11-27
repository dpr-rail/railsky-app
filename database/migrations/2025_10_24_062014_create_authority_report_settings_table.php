<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('authority_report_settings', function (Blueprint $table) {
            $table->id();
            // No tenant_id needed - using multi-database tenancy
            $table->string('authority_email', 255);
            $table->integer('competence_check_interval_months')->default(36);
            $table->integer('retention_period_years')->default(10);
            $table->timestamps();

            $table->comment('Settings for authority reporting system (multi-database tenancy)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('authority_report_settings');
    }
};
