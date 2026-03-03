<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inspection Management Tables for Infrastructure Module
 *
 * Creates tables for managing recurring inspections of infrastructure elements.
 * Pattern mirrors Personal Management monitoring (Cycle → Event → Execution → CriteriaResult).
 *
 * Module: Infrastructure
 */
return new class extends Migration
{
    public function up(): void
    {
        // ================================================================
        // inf_inspection_cycles - Prüfzyklus-Definition pro Elementtyp
        // ================================================================
        Schema::create('inf_inspection_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('element_type_id')->constrained('inf_element_types')->cascadeOnDelete();
            $table->foreignId('line_id')->nullable()->constrained('inf_lines')->nullOnDelete();
            $table->string('code', 100);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->integer('interval_months')->default(12);
            $table->integer('warning_days_before')->default(30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['element_type_id', 'line_id', 'code']);
            $table->index('element_type_id');
            $table->index('line_id');
            $table->index('is_active');
        });

        // ================================================================
        // inf_inspection_events - Prüfungsarten/Checklisten im Zyklus
        // ================================================================
        Schema::create('inf_inspection_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_cycle_id')->constrained('inf_inspection_cycles')->cascadeOnDelete();
            $table->string('code', 100);
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->boolean('is_mandatory')->default(true);
            $table->json('evaluation_criteria')->nullable();
            $table->text('instructions')->nullable();
            $table->json('required_documentation')->nullable();
            $table->integer('duration_minutes')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['inspection_cycle_id', 'code']);
            $table->index('inspection_cycle_id');
        });

        // ================================================================
        // inf_inspection_executions - Konkrete Prüfungsaufträge pro Element
        // ================================================================
        Schema::create('inf_inspection_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('element_id')->constrained('inf_elements')->cascadeOnDelete();
            $table->foreignId('inspection_event_id')->constrained('inf_inspection_events');
            $table->foreignId('inspection_cycle_id')->constrained('inf_inspection_cycles'); // denormalisiert
            $table->date('planned_date')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('executor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 50)->default('scheduled'); // scheduled/in_progress/completed/cancelled
            $table->string('result', 50)->nullable(); // passed/failed/conditional
            $table->text('observations')->nullable();
            $table->text('notes')->nullable();
            $table->text('signature_data')->nullable();
            $table->decimal('overall_score', 5, 2)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['element_id', 'status']);
            $table->index(['planned_date', 'status']);
            $table->index('inspection_cycle_id');
            $table->index('inspection_event_id');
            $table->index('executor_id');
        });

        // ================================================================
        // inf_inspection_criteria_results - Ergebnisse pro Kriterium
        // ================================================================
        Schema::create('inf_inspection_criteria_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_execution_id')->constrained('inf_inspection_executions')->cascadeOnDelete();
            $table->string('criteria_name', 255);
            $table->string('criteria_code', 100)->nullable();
            $table->string('criteria_type', 50);
            $table->decimal('score', 5, 2)->nullable();
            $table->decimal('max_score', 5, 2)->nullable();
            $table->text('text_value')->nullable();
            $table->boolean('boolean_value')->nullable();
            $table->timestamp('timestamp_value')->nullable();
            $table->text('note_value')->nullable();
            $table->json('additional_data')->nullable();
            $table->timestamps();

            $table->index('inspection_execution_id');
        });

        // ================================================================
        // inf_defects - Mängel (standalone oder prüfungsgebunden)
        // ================================================================
        Schema::create('inf_defects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('element_id')->nullable()->constrained('inf_elements')->nullOnDelete();
            $table->foreignId('line_id')->constrained('inf_lines');
            $table->foreignId('inspection_execution_id')->nullable()->constrained('inf_inspection_executions')->nullOnDelete();
            $table->string('code', 100)->nullable();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->decimal('km_location', 8, 3)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('severity', 50)->default('minor'); // critical/major/minor
            $table->string('status', 50)->default('open'); // open/in_progress/resolved/verified
            $table->date('due_date')->nullable();
            $table->foreignId('reported_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('photos')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['line_id', 'status']);
            $table->index('severity');
            $table->index('assigned_to_id');
            $table->index('element_id');
            $table->index('inspection_execution_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inf_defects');
        Schema::dropIfExists('inf_inspection_criteria_results');
        Schema::dropIfExists('inf_inspection_executions');
        Schema::dropIfExists('inf_inspection_events');
        Schema::dropIfExists('inf_inspection_cycles');
    }
};
