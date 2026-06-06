<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inf_inspection_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('element_type_id')
                ->constrained('inf_element_types')
                ->cascadeOnDelete();
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->json('photos')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['element_type_id', 'is_active']);
        });

        Schema::create('inf_inspection_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checklist_id')
                ->constrained('inf_inspection_checklists')
                ->cascadeOnDelete();
            $table->string('code', 100)->nullable();
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->string('item_type', 20)->default('check'); // check|measurement
            $table->integer('sort_order')->default(0);
            $table->boolean('is_required')->default(true);
            $table->boolean('allows_comment')->default(true);
            $table->boolean('allows_photo')->default(true);
            $table->boolean('allows_document')->default(true);

            // Measurement-only fields
            $table->string('unit', 20)->nullable(); // mm|cm|m|s|ms|custom
            $table->string('unit_label', 50)->nullable();
            $table->tinyInteger('decimal_places')->default(2);
            $table->decimal('sr100_lower', 12, 4)->nullable();
            $table->decimal('sr100_upper', 12, 4)->nullable();
            $table->decimal('srlim_lower', 12, 4)->nullable();
            $table->decimal('srlim_upper', 12, 4)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['checklist_id', 'item_type']);
        });

        Schema::create('inf_checklist_item_inspection_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checklist_item_id')
                ->constrained('inf_inspection_checklist_items')
                ->cascadeOnDelete();
            $table->foreignId('inspection_event_id')
                ->constrained('inf_inspection_events')
                ->cascadeOnDelete();

            $table->unique(['checklist_item_id', 'inspection_event_id']);
        });

        Schema::create('inf_inspection_checklist_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_execution_id')
                ->constrained('inf_inspection_executions')
                ->cascadeOnDelete();
            $table->foreignId('checklist_item_id')
                ->constrained('inf_inspection_checklist_items')
                ->cascadeOnDelete();
            $table->foreignId('element_id')
                ->constrained('inf_elements')
                ->cascadeOnDelete();
            $table->string('result', 20)->nullable(); // ok|nok|not_applicable
            $table->decimal('measurement_value', 12, 4)->nullable();
            $table->string('measurement_status', 20)->nullable(); // ok|sr100|srlim
            $table->text('comment')->nullable();
            $table->json('photos')->nullable();
            $table->json('documents')->nullable();
            $table->foreignId('auto_defect_id')
                ->nullable()
                ->constrained('inf_defects')
                ->nullOnDelete();
            $table->text('defect_declined_reason')->nullable();
            $table->timestamps();

            $table->unique(['inspection_execution_id', 'checklist_item_id', 'element_id']);
            $table->index('inspection_execution_id');
            $table->index('checklist_item_id');
            $table->index('element_id');
            $table->index('auto_defect_id');
        });

        Schema::table('inf_inspection_executions', function (Blueprint $table) {
            $table->foreignId('checklist_id')
                ->nullable()
                ->after('inspection_cycle_id')
                ->constrained('inf_inspection_checklists')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inf_inspection_executions', function (Blueprint $table) {
            $table->dropForeign(['checklist_id']);
            $table->dropColumn('checklist_id');
        });

        Schema::dropIfExists('inf_inspection_checklist_results');
        Schema::dropIfExists('inf_checklist_item_inspection_events');
        Schema::dropIfExists('inf_inspection_checklist_items');
        Schema::dropIfExists('inf_inspection_checklists');
    }
};
