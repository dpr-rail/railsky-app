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
        Schema::table('security_events', function (Blueprint $table) {
            // Only add columns that don't exist
            if (! Schema::hasColumn('security_events', 'title')) {
                $table->string('title')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'description')) {
                $table->text('description')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'immediate_actions_taken')) {
                $table->text('immediate_actions_taken')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'investigation_findings')) {
                $table->text('investigation_findings')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'corrective_actions')) {
                $table->text('corrective_actions')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'preventive_actions')) {
                $table->text('preventive_actions')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'location')) {
                $table->string('location')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'occurrence_time')) {
                $table->datetime('occurrence_time')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'occurrence_date')) {
                $table->date('occurrence_date')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'follow_up_required')) {
                $table->boolean('follow_up_required')->default(false);
            }
            if (! Schema::hasColumn('security_events', 'follow_up_date')) {
                $table->date('follow_up_date')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'closed_at')) {
                $table->datetime('closed_at')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'attachments')) {
                $table->json('attachments')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'witness_statements')) {
                $table->json('witness_statements')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'investigation_notes')) {
                $table->json('investigation_notes')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'csm_classification')) {
                $table->string('csm_classification')->nullable();
            }
            if (! Schema::hasColumn('security_events', 'reported_by_employee_id')) {
                $table->foreignId('reported_by_employee_id')->nullable()->constrained('employees')->onDelete('set null');
            }
            if (! Schema::hasColumn('security_events', 'assigned_to_employee_id')) {
                $table->foreignId('assigned_to_employee_id')->nullable()->constrained('employees')->onDelete('set null');
            }
            if (! Schema::hasColumn('security_events', 'closed_by_employee_id')) {
                $table->foreignId('closed_by_employee_id')->nullable()->constrained('employees')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {

        // Skip for SQLite (testing environment)

        if (Schema::getConnection()->getDriverName() === 'sqlite') {

            return;

        }

        Schema::table('security_events', function (Blueprint $table) {
            $table->dropColumn([
                'title',
                'immediate_actions_taken',
                'investigation_findings',
                'corrective_actions',
                'preventive_actions',
                'location',
                'occurrence_time',
                'occurrence_date',
                'follow_up_required',
                'follow_up_date',
                'closed_at',
                'attachments',
                'witness_statements',
                'investigation_notes',
                'csm_classification',
            ]);
        });
    }
};
