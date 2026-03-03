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
        Schema::create('exam_registrations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id'); // Candidate
            $table->foreign('employee_id')
                ->references('id')
                ->on('employees')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('exam_type_id');
            $table->foreign('exam_type_id')
                ->references('id')
                ->on('exam_types')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('exam_type_sequence_id');
            $table->foreign('exam_type_sequence_id')
                ->references('id')
                ->on('exam_type_sequences')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('exam_registration_form_id');
            $table->foreign('exam_registration_form_id')
                ->references('id')
                ->on('exam_registration_forms')
                ->cascadeOnDelete();
            $table->json('form_responses'); // Candidate's registration form data
            $table->json('uploaded_files')->nullable(); // File uploads from registration
            $table->enum('status', [
                'draft',
                'submitted',
                'approved',
                'rejected',
                'scheduled',
                'completed',
            ])->default('draft');
            $table->unsignedBigInteger('reviewed_by_user_id')->nullable();
            $table->foreign('reviewed_by_user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->comment('Exam registrations from candidates (Personnel)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_registrations');
    }
};
