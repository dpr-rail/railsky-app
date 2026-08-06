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
        // SQLite's native DROP COLUMN errors on indexes that still reference
        // the column being dropped below (Postgres/MySQL cascade automatically).
        // The original table has a ['tenant_id', 'status'] composite index.
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            foreach (DB::select('PRAGMA index_list("employee_monitorings")') as $index) {
                $cols = collect(DB::select('PRAGMA index_info("'.$index->name.'")'))->pluck('name');
                if ($cols->contains('status')) {
                    DB::statement('DROP INDEX "'.$index->name.'"');
                }
            }
        }

        Schema::table('employee_monitorings', function (Blueprint $table) {
            // Add monitoring_cycle_id to link with monitoring cycles
            $table->foreignId('monitoring_cycle_id')->nullable()->after('employee_id')->constrained()->nullOnDelete();

            // Remove fields that don't match model
            $table->dropColumn(['reason', 'frequency', 'requirements', 'description', 'internal_notes']);

            // Update status enum to match model expectations
            $table->dropColumn('status');
            $table->enum('status', ['pending', 'active', 'completed', 'cancelled'])->default('pending')->after('end_date');

            // Add fields from model
            $table->foreignId('supervisor_employee_id')->nullable()->after('status')->constrained('employees')->nullOnDelete();
            $table->json('assessment_criteria')->nullable()->after('supervisor_employee_id');
            $table->decimal('performance_score', 5, 2)->nullable()->after('assessment_criteria');
            $table->text('strengths')->nullable()->after('performance_score');
            $table->text('weaknesses')->nullable()->after('strengths');
            $table->text('improvement_areas')->nullable()->after('weaknesses');
            $table->text('action_plan')->nullable()->after('improvement_areas');
            $table->boolean('follow_up_required')->default(false)->after('action_plan');
            $table->date('follow_up_date')->nullable()->after('follow_up_required');
            $table->text('notes')->nullable()->after('follow_up_date');
            $table->json('attachments')->nullable()->after('notes');
            $table->timestamp('completed_at')->nullable()->after('attachments');
            $table->foreignId('completed_by_employee_id')->nullable()->after('completed_at')->constrained('employees')->nullOnDelete();

            // Update foreign keys to reference employees instead of users
            $table->dropForeign(['created_by']);
            $table->dropForeign(['approved_by']);
            $table->dropColumn(['created_by', 'approved_by', 'approved_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This is a complex rollback - recommend restoring from backup
        throw new \Exception('Complex rollback - please restore from backup if needed.');
    }
};
