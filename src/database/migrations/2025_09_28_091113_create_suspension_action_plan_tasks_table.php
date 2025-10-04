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
        Schema::create('suspension_action_plan_tasks', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('employee_suspension_id')->unsigned();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('task_type'); // 'training', 'medical_checkup', 'competency_verification', 'documentation', 'custom'
            $table->string('priority')->default('medium'); // 'low', 'medium', 'high', 'critical'
            $table->string('status')->default('pending'); // 'pending', 'in_progress', 'completed', 'cancelled', 'overdue'

            // Verantwortlichkeiten
            $table->bigInteger('assigned_to_employee_id')->unsigned()->nullable();
            $table->bigInteger('responsible_department_id')->unsigned()->nullable();
            $table->bigInteger('supervisor_employee_id')->unsigned()->nullable();

            // Zeitplanung
            $table->date('due_date')->nullable();
            $table->date('start_date')->nullable();
            $table->date('completed_date')->nullable();
            $table->integer('estimated_hours')->nullable();
            $table->integer('actual_hours')->nullable();

            // Genehmigung und Workflow
            $table->boolean('requires_approval')->default(false);
            $table->string('approval_status')->default('not_required'); // 'not_required', 'pending', 'approved', 'rejected'
            $table->bigInteger('approved_by_employee_id')->unsigned()->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('approval_notes')->nullable();

            // Fortschritt und Dokumentation
            $table->integer('progress_percentage')->default(0);
            $table->text('completion_notes')->nullable();
            $table->json('attachments')->nullable();
            $table->json('verification_criteria')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->bigInteger('verified_by_employee_id')->unsigned()->nullable();
            $table->timestamp('verified_at')->nullable();

            // Sortierung und Abhängigkeiten
            $table->integer('sort_order')->default(0);
            $table->json('dependencies')->nullable(); // Array von task IDs, die vorher abgeschlossen sein müssen

            $table->timestamps();
            $table->softDeletes();

            // Foreign Key Constraints
            $table->foreign('employee_suspension_id')->references('id')->on('employee_suspensions')->onDelete('cascade');
            $table->foreign('assigned_to_employee_id')->references('id')->on('employees')->onDelete('set null');
            $table->foreign('supervisor_employee_id')->references('id')->on('employees')->onDelete('set null');
            $table->foreign('approved_by_employee_id')->references('id')->on('employees')->onDelete('set null');
            $table->foreign('verified_by_employee_id')->references('id')->on('employees')->onDelete('set null');

            // Indexes
            $table->index(['employee_suspension_id', 'status']);
            $table->index(['assigned_to_employee_id', 'status']);
            $table->index(['due_date', 'status']);
            $table->index('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suspension_action_plan_tasks');
    }
};
