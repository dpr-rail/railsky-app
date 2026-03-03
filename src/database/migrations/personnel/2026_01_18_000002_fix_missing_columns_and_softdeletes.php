<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Fixes missing columns and soft deletes for various training/exam tables.
     */
    public function up(): void
    {
        // 1. Add sort_order to training_route_sections
        if (Schema::hasTable('training_route_sections') && ! Schema::hasColumn('training_route_sections', 'sort_order')) {
            Schema::table('training_route_sections', function (Blueprint $table) {
                $table->integer('sort_order')->default(0)->after('sequence');
            });
        }

        // 2. Add soft deletes to exam_session_examiners
        if (Schema::hasTable('exam_session_examiners') && ! Schema::hasColumn('exam_session_examiners', 'deleted_at')) {
            Schema::table('exam_session_examiners', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        // 3. Fix exam_eligibility_criteria - add criterion_reference_id and is_active columns
        if (Schema::hasTable('exam_eligibility_criteria')) {
            if (! Schema::hasColumn('exam_eligibility_criteria', 'criterion_reference_id')) {
                Schema::table('exam_eligibility_criteria', function (Blueprint $table) {
                    $table->unsignedBigInteger('criterion_reference_id')->nullable()->after('criterion_type');
                });
            }
            if (! Schema::hasColumn('exam_eligibility_criteria', 'is_active')) {
                Schema::table('exam_eligibility_criteria', function (Blueprint $table) {
                    $table->boolean('is_active')->default(true)->after('minimum_completions');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Remove sort_order from training_route_sections
        if (Schema::hasTable('training_route_sections') && Schema::hasColumn('training_route_sections', 'sort_order')) {
            Schema::table('training_route_sections', function (Blueprint $table) {
                $table->dropColumn('sort_order');
            });
        }

        // 2. Remove soft deletes from exam_session_examiners
        if (Schema::hasTable('exam_session_examiners') && Schema::hasColumn('exam_session_examiners', 'deleted_at')) {
            Schema::table('exam_session_examiners', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }

        // 3. Remove criterion_reference_id and is_active from exam_eligibility_criteria
        if (Schema::hasTable('exam_eligibility_criteria')) {
            Schema::table('exam_eligibility_criteria', function (Blueprint $table) {
                if (Schema::hasColumn('exam_eligibility_criteria', 'criterion_reference_id')) {
                    $table->dropColumn('criterion_reference_id');
                }
                if (Schema::hasColumn('exam_eligibility_criteria', 'is_active')) {
                    $table->dropColumn('is_active');
                }
            });
        }
    }
};
