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
        Schema::create('monitoring_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_monitoring_id')->constrained()->cascadeOnDelete();
            $table->string('event_type'); // observation, assessment, interview, test, review, incident
            $table->dateTime('event_date');
            $table->text('description');
            $table->foreignId('observer_employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('location')->nullable();
            $table->decimal('assessment_score', 5, 2)->nullable();
            $table->json('criteria_scores')->nullable();
            $table->text('observations')->nullable();
            $table->text('recommendations')->nullable();
            $table->json('follow_up_actions')->nullable();
            $table->json('attachments')->nullable();
            $table->boolean('is_critical')->default(false);
            $table->boolean('requires_immediate_action')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'employee_monitoring_id']);
            $table->index(['tenant_id', 'event_type']);
            $table->index(['event_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monitoring_events');
    }
};
