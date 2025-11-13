<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Skip for SQLite (testing environment)
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('monitoring_cycles', function (Blueprint $table) {
            // Rename interval_days to frequency_months to match model
            $table->renameColumn('interval_days', 'frequency_months');

            // Add new fields to match model expectations
            $table->string('cycle_type')->after('description')->default('performance');
            $table->json('evaluation_criteria')->nullable()->after('cycle_type');
            $table->integer('notification_days_before')->after('warning_days_before')->default(30);
            $table->boolean('requires_external_assessor')->after('notification_days_before')->default(false);
            $table->decimal('min_score_threshold', 5, 2)->nullable()->after('requires_external_assessor');
            $table->decimal('max_score_threshold', 5, 2)->nullable()->after('min_score_threshold');
            $table->string('template_file')->nullable()->after('max_score_threshold');

            // Rename warning_days_before to keep it but adjust naming
            $table->dropColumn('warning_days_before');
        });

        // Update frequency_months to be in months instead of days
        DB::statement('UPDATE monitoring_cycles SET frequency_months = ROUND(frequency_months / 30.0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('monitoring_cycles', function (Blueprint $table) {
            // Reverse the changes
            $table->renameColumn('frequency_months', 'interval_days');
            $table->dropColumn([
                'cycle_type',
                'evaluation_criteria',
                'notification_days_before',
                'requires_external_assessor',
                'min_score_threshold',
                'max_score_threshold',
                'template_file',
            ]);
            $table->integer('warning_days_before')->default(30);
        });
    }
};
