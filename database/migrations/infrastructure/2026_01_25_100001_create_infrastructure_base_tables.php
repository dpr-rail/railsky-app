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
        // Infrastructure Lines (Strecken) - Operating Units for Infrastructure Module
        Schema::create('inf_lines', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50); // e.g., "6100"
            $table->string('name', 255); // e.g., "Hamburg - Berlin"
            $table->text('description')->nullable();
            $table->string('infrastructure_manager', 255)->nullable();
            $table->string('line_category', 50)->nullable(); // EN 15528 (A, B1, C2...)
            $table->string('line_type', 50)->nullable(); // mainLine, branchLine
            $table->decimal('length_km', 10, 3)->nullable();
            $table->unsignedBigInteger('begins_in_op_id')->nullable(); // FK to inf_elements (OperationalPoint)
            $table->unsignedBigInteger('ends_in_op_id')->nullable(); // FK to inf_elements (OperationalPoint)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique('code');
            $table->comment('Infrastructure Lines (Strecken) - Operating Units for Infrastructure Module');
        });

        // Element Types (Baumstruktur, Tenant-definierbar)
        Schema::create('inf_element_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('code', 100);
            $table->string('name_de', 255);
            $table->string('name_en', 255)->nullable();
            $table->string('icon', 100)->nullable(); // Heroicon name or custom
            $table->string('color', 7)->nullable(); // Hex color for map
            $table->string('railml_type', 100)->nullable(); // Mapping to RailML type
            $table->boolean('is_point_element')->default(true); // true = single km, false = km range
            $table->boolean('is_system_type')->default(false); // System-provided types
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('parent_id')
                ->references('id')
                ->on('inf_element_types')
                ->nullOnDelete();

            $table->unique('code');
            $table->index('parent_id');
            $table->comment('Infrastructure Element Types - Tree structure, tenant-definable (Infrastructure)');
        });

        // Elements (Instanzen)
        Schema::create('inf_elements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('line_id');
            $table->unsignedBigInteger('element_type_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('code', 100); // e.g., "W1", "N1"
            $table->string('name', 255);
            $table->decimal('km_from', 10, 3)->nullable();
            $table->decimal('km_to', 10, 3)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('state', 50)->default('operational'); // operational, planned, closed, dismantled
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('line_id')
                ->references('id')
                ->on('inf_lines')
                ->cascadeOnDelete();

            $table->foreign('element_type_id')
                ->references('id')
                ->on('inf_element_types')
                ->restrictOnDelete();

            $table->foreign('parent_id')
                ->references('id')
                ->on('inf_elements')
                ->nullOnDelete();

            $table->unique(['line_id', 'code']);
            $table->index('element_type_id');
            $table->index('parent_id');
            $table->index('km_from');
            $table->index(['latitude', 'longitude']);
            $table->comment('Infrastructure Elements - Instances of element types (Infrastructure)');
        });

        // Add self-referencing FK for inf_lines after inf_elements exists
        Schema::table('inf_lines', function (Blueprint $table) {
            $table->foreign('begins_in_op_id')
                ->references('id')
                ->on('inf_elements')
                ->nullOnDelete();

            $table->foreign('ends_in_op_id')
                ->references('id')
                ->on('inf_elements')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inf_lines', function (Blueprint $table) {
            $table->dropForeign(['begins_in_op_id']);
            $table->dropForeign(['ends_in_op_id']);
        });

        Schema::dropIfExists('inf_elements');
        Schema::dropIfExists('inf_element_types');
        Schema::dropIfExists('inf_lines');
    }
};
