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
        Schema::create('exam_certificate_layouts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_type_id');
            $table->foreign('exam_type_id')
                ->references('id')
                ->on('exam_types')
                ->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('layout_config'); // Visual layout configuration for drag-and-drop builder
            $table->text('header_html')->nullable();
            $table->text('footer_html')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->comment('Certificate layouts for exam certificates (Personnel)');
        });

        Schema::create('exam_eligibility_criteria', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_type_id');
            $table->foreign('exam_type_id')
                ->references('id')
                ->on('exam_types')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('exam_type_sequence_id')->nullable();
            $table->foreign('exam_type_sequence_id')
                ->references('id')
                ->on('exam_type_sequences')
                ->cascadeOnDelete();
            $table->string('criterion_type'); // 'training_content', 'training_route', 'previous_exam'
            $table->unsignedBigInteger('training_content_type_id')->nullable();
            $table->foreign('training_content_type_id')
                ->references('id')
                ->on('training_content_types')
                ->nullOnDelete();
            $table->unsignedBigInteger('training_route_id')->nullable();
            $table->foreign('training_route_id')
                ->references('id')
                ->on('training_routes')
                ->nullOnDelete();
            $table->unsignedBigInteger('training_location_id')->nullable();
            $table->foreign('training_location_id')
                ->references('id')
                ->on('training_locations')
                ->nullOnDelete();
            $table->unsignedBigInteger('prerequisite_exam_type_id')->nullable();
            $table->foreign('prerequisite_exam_type_id')
                ->references('id')
                ->on('exam_types')
                ->nullOnDelete();
            $table->integer('minimum_completions')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->comment('Eligibility criteria for exam registration (Personnel)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_eligibility_criteria');
        Schema::dropIfExists('exam_certificate_layouts');
    }
};
