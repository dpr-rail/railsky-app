<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Columns the exam models and services already write but the schema never
 * got (Area: Personnel, feature exam_organization):
 *
 * - exam_assessments.created_by_user_id: who recorded the assessment
 *   (ExamAssessmentService::createAssessment)
 * - exam_registrations.approved_by_user_id / approved_at: who admitted the
 *   candidate and when (ExamRegistration fillables)
 * - exam_registrations.scheduled_date: planned exam date, set when a session is
 *   scheduled (ExamSessionService::createSession / updateSchedule)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exam_assessments') && ! Schema::hasColumn('exam_assessments', 'created_by_user_id')) {
            Schema::table('exam_assessments', function (Blueprint $table) {
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            });
        }

        if (Schema::hasTable('exam_registrations')) {
            Schema::table('exam_registrations', function (Blueprint $table) {
                if (! Schema::hasColumn('exam_registrations', 'approved_by_user_id')) {
                    $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('exam_registrations', 'approved_at')) {
                    $table->timestamp('approved_at')->nullable();
                }
                if (! Schema::hasColumn('exam_registrations', 'scheduled_date')) {
                    $table->timestamp('scheduled_date')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('exam_assessments', 'created_by_user_id')) {
            Schema::table('exam_assessments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by_user_id');
            });
        }

        Schema::table('exam_registrations', function (Blueprint $table) {
            if (Schema::hasColumn('exam_registrations', 'approved_by_user_id')) {
                $table->dropConstrainedForeignId('approved_by_user_id');
            }
            foreach (['approved_at', 'scheduled_date'] as $column) {
                if (Schema::hasColumn('exam_registrations', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
