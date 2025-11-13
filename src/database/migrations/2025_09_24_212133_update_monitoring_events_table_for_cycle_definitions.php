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
        // Skip for SQLite (testing environment)
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('monitoring_events', function (Blueprint $table) {
            // Remove old columns that are now in executions
            $table->dropColumn([
                'employee_monitoring_id',
                'event_date',
                'observer_employee_id',
                'location',
                'assessment_score',
                'criteria_scores',
                'observations',
                'recommendations',
                'follow_up_actions',
                'attachments',
                'is_critical',
                'requires_immediate_action',
            ]);

            // Add new columns for event definitions
            $table->foreignId('monitoring_cycle_id')->after('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name')->after('event_type');
            $table->boolean('is_mandatory')->default(false)->after('description');
            $table->json('evaluation_criteria')->nullable()->after('is_mandatory');
            $table->text('instructions')->nullable()->after('evaluation_criteria');
            $table->json('required_documentation')->nullable()->after('instructions');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Complex rollback - recommend backup restore
        throw new \Exception('Complex rollback - please restore from backup if needed.');
    }
};
