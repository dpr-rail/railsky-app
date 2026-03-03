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
        Schema::create('exam_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->comment('Exam types for personnel exam organization (Personnel)');
        });

        Schema::create('exam_type_sequences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_type_id');
            $table->foreign('exam_type_id')
                ->references('id')
                ->on('exam_types')
                ->cascadeOnDelete();
            $table->string('name'); // e.g., "Sim Prüfung", "Erstversuch", "1. Wiederholung"
            $table->string('code')->unique();
            $table->integer('sequence_order'); // Order in the sequence
            $table->unsignedBigInteger('prerequisite_sequence_id')->nullable();
            $table->foreign('prerequisite_sequence_id')
                ->references('id')
                ->on('exam_type_sequences')
                ->nullOnDelete();
            $table->enum('prerequisite_result', ['passed', 'failed', 'any'])->default('any');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->comment('Exam type sequences defining the progression (Personnel)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_type_sequences');
        Schema::dropIfExists('exam_types');
    }
};
