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
        Schema::create('suspension_workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('employee_suspension_id')->unsigned();
            $table->string('step_name');
            $table->text('step_description')->nullable();
            $table->string('step_type'); // 'approval', 'review', 'notification', 'decision', 'action'
            $table->integer('step_order');

            // Verantwortlichkeiten
            $table->string('responsible_role'); // 'supervisor', 'hr_manager', 'department_head', 'safety_officer', 'medical_officer'
            $table->bigInteger('assigned_to_employee_id')->unsigned()->nullable();
            $table->json('eligible_approvers')->nullable(); // Array von Employee IDs, die genehmigen können

            // Status und Timing
            $table->string('status')->default('pending'); // 'pending', 'in_progress', 'completed', 'rejected', 'skipped'
            $table->date('due_date')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->bigInteger('completed_by_employee_id')->unsigned()->nullable();

            // Entscheidung und Kommentare
            $table->string('decision')->nullable(); // 'approved', 'rejected', 'needs_revision', 'escalated'
            $table->text('comments')->nullable();
            $table->json('decision_criteria')->nullable();
            $table->json('attachments')->nullable();

            // Workflow-Logik
            $table->boolean('is_required')->default(true);
            $table->boolean('can_be_skipped')->default(false);
            $table->json('skip_conditions')->nullable();
            $table->string('escalation_rule')->nullable(); // 'auto_approve_after_days', 'escalate_to_supervisor', 'require_manual_intervention'
            $table->integer('escalation_days')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Foreign Key Constraints
            $table->foreign('employee_suspension_id')->references('id')->on('employee_suspensions')->onDelete('cascade');
            $table->foreign('assigned_to_employee_id')->references('id')->on('employees')->onDelete('set null');
            $table->foreign('completed_by_employee_id')->references('id')->on('employees')->onDelete('set null');

            // Indexes
            $table->index(['employee_suspension_id', 'step_order']);
            $table->index(['assigned_to_employee_id', 'status']);
            $table->index(['status', 'due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suspension_workflow_steps');
    }
};
