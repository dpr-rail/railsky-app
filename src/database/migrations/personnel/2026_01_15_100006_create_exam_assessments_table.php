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
        Schema::create('exam_assessments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_session_id');
            $table->foreign('exam_session_id')
                ->references('id')
                ->on('exam_sessions')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('exam_assessment_form_id');
            $table->foreign('exam_assessment_form_id')
                ->references('id')
                ->on('exam_assessment_forms')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('created_by_examiner_id'); // Lead examiner who creates
            $table->foreign('created_by_examiner_id')
                ->references('id')
                ->on('employees')
                ->cascadeOnDelete();
            $table->json('assessment_data'); // Niederschrift form responses
            $table->json('uploaded_files')->nullable();
            $table->enum('result', ['passed', 'failed', 'pending'])->default('pending');
            $table->enum('status', [
                'draft',
                'submitted',
                'pending_examiner_approval',
                'pending_manager_approval',
                'approved',
                'rejected',
            ])->default('draft');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->comment('Exam assessment/Niederschrift documents (Personnel)');
        });

        Schema::create('exam_assessment_approvals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_assessment_id');
            $table->foreign('exam_assessment_id')
                ->references('id')
                ->on('exam_assessments')
                ->cascadeOnDelete();
            $table->enum('approver_type', ['examiner', 'manager']);
            $table->unsignedBigInteger('approver_employee_id')->nullable(); // For examiner
            $table->foreign('approver_employee_id')
                ->references('id')
                ->on('employees')
                ->nullOnDelete();
            $table->unsignedBigInteger('approver_user_id')->nullable(); // For manager
            $table->foreign('approver_user_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('comments')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->integer('approval_order'); // 1 = lead examiner, 2 = co-examiner, 3 = manager
            $table->timestamps();
            $table->comment('Three-stage approval workflow for exam assessments (Personnel)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_assessment_approvals');
        Schema::dropIfExists('exam_assessments');
    }
};
