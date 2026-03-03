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
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_registration_id');
            $table->foreign('exam_registration_id')
                ->references('id')
                ->on('exam_registrations')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('exam_type_id');
            $table->foreign('exam_type_id')
                ->references('id')
                ->on('exam_types')
                ->cascadeOnDelete();
            $table->dateTime('scheduled_date');
            $table->string('location')->nullable();
            $table->enum('status', [
                'scheduled',
                'in_progress',
                'completed',
                'cancelled',
            ])->default('scheduled');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->foreign('created_by_user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->comment('Scheduled exam sessions with date and examiners (Personnel)');
        });

        Schema::create('exam_session_examiners', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_session_id');
            $table->foreign('exam_session_id')
                ->references('id')
                ->on('exam_sessions')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('examiner_employee_id');
            $table->foreign('examiner_employee_id')
                ->references('id')
                ->on('employees')
                ->cascadeOnDelete();
            $table->enum('role', ['lead', 'co_examiner'])->default('co_examiner');
            $table->boolean('has_conflict')->default(false); // Trained the candidate
            $table->text('conflict_notes')->nullable();
            $table->timestamps();
            $table->unique(['exam_session_id', 'examiner_employee_id'], 'session_examiner_unique');
            $table->comment('Examiners assigned to exam sessions (Personnel)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_session_examiners');
        Schema::dropIfExists('exam_sessions');
    }
};
