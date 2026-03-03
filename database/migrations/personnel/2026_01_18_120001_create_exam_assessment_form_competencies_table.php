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
        // Link exam assessment forms to the competencies (qualification types) they assess
        Schema::create('exam_assessment_form_competencies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_assessment_form_id');
            $table->foreign('exam_assessment_form_id')
                ->references('id')
                ->on('exam_assessment_forms')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('qualification_type_id');
            $table->foreign('qualification_type_id')
                ->references('id')
                ->on('qualification_types')
                ->cascadeOnDelete();
            $table->string('schema_field_key')->nullable(); // Links to field_name in schema that assesses this competency
            $table->text('assessment_criteria')->nullable(); // Optional notes on how this competency is assessed
            $table->integer('display_order')->default(0); // Order on certificate
            $table->timestamps();

            // Unique constraint: each competency can only be linked once per form
            $table->unique(['exam_assessment_form_id', 'qualification_type_id'], 'unique_form_competency');

            $table->comment('Links exam assessment forms to competencies they assess (Personnel)');
        });

        // Extend exam_certificate_layouts with competency display configuration
        Schema::table('exam_certificate_layouts', function (Blueprint $table) {
            $table->json('competency_display_config')->nullable()->after('layout_config');
            $table->comment('Certificate layout templates with competency display configuration (Personnel)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exam_certificate_layouts', function (Blueprint $table) {
            $table->dropColumn('competency_display_config');
        });

        Schema::dropIfExists('exam_assessment_form_competencies');
    }
};
