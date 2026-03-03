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
        Schema::create('exam_registration_forms', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_type_id');
            $table->foreign('exam_type_id')
                ->references('id')
                ->on('exam_types')
                ->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('schema'); // Dynamic form fields (similar to training feedback forms)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->comment('Registration forms for exam candidates (Personnel)');
        });

        Schema::create('exam_assessment_forms', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_type_id');
            $table->foreign('exam_type_id')
                ->references('id')
                ->on('exam_types')
                ->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('schema'); // Dynamic fields for assessment/niederschrift
            $table->boolean('requires_all_examiners_approval')->default(false);
            $table->boolean('requires_manager_approval')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->comment('Assessment/Niederschrift forms for exam sessions (Personnel)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_assessment_forms');
        Schema::dropIfExists('exam_registration_forms');
    }
};
