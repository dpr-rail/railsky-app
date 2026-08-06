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
        $droppedColumns = [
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
        ];

        // SQLite's native DROP COLUMN errors on a column that's still part of
        // a foreign key definition or an index (Postgres/MySQL cascade
        // automatically). employee_monitoring_id and event_date are both indexed.
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            foreach (DB::select('PRAGMA index_list("monitoring_events")') as $index) {
                $cols = collect(DB::select('PRAGMA index_info("'.$index->name.'")'))->pluck('name');
                if ($cols->intersect($droppedColumns)->isNotEmpty()) {
                    DB::statement('DROP INDEX "'.$index->name.'"');
                }
            }
        }

        Schema::table('monitoring_events', function (Blueprint $table) use ($droppedColumns) {
            $table->dropForeign(['employee_monitoring_id']);
            $table->dropForeign(['observer_employee_id']);

            // Remove old columns that are now in executions
            $table->dropColumn($droppedColumns);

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
