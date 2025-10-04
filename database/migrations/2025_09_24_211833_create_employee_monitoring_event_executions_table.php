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
        Schema::create('employee_monitoring_event_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_monitoring_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monitoring_event_id')->constrained()->cascadeOnDelete();
            $table->dateTime('executed_at');
            $table->foreignId('executor_employee_id')->constrained('employees')->cascadeOnDelete(); // Wer das Event durchgeführt hat
            $table->string('location')->nullable();
            $table->enum('status', ['scheduled', 'in_progress', 'completed', 'cancelled'])->default('scheduled');
            $table->decimal('overall_score', 5, 2)->nullable();
            $table->text('observations')->nullable();
            $table->text('recommendations')->nullable();
            $table->json('follow_up_actions')->nullable();
            $table->json('attachments')->nullable();
            $table->boolean('is_critical')->default(false);
            $table->boolean('requires_follow_up')->default(false);
            $table->date('follow_up_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'employee_monitoring_id']);
            $table->index(['tenant_id', 'monitoring_event_id']);
            $table->index(['executed_at']);
            $table->index(['status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_monitoring_event_executions');
    }
};
