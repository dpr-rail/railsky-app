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
        Schema::table('exam_assessment_form_competencies', function (Blueprint $table) {
            if (Schema::hasColumn('exam_assessment_form_competencies', 'passing_threshold')) {
                $table->dropColumn('passing_threshold');
            }
            if (Schema::hasColumn('exam_assessment_form_competencies', 'weight')) {
                $table->dropColumn('weight');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exam_assessment_form_competencies', function (Blueprint $table) {
            $table->integer('passing_threshold')->nullable();
            $table->integer('weight')->default(1);
        });
    }
};
