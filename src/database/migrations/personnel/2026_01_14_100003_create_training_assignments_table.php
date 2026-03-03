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
        // Training assignments (main container for a trainee's training plan)
        Schema::create('training_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id'); // The trainee
            $table->unsignedBigInteger('target_function_id'); // Function they're being trained for (NEW)
            $table->unsignedBigInteger('training_manager_id'); // Employee who manages the training
            $table->unsignedBigInteger('professional_experience_type_id'); // Trainee's experience level
            $table->date('start_date');
            $table->date('expected_completion_date')->nullable();
            $table->date('actual_completion_date')->nullable();
            $table->enum('status', ['draft', 'active', 'completed', 'cancelled'])->default('draft');
            $table->text('notes')->nullable();
            $table->text('justification_for_reduction')->nullable(); // If training manager reduces requirements
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('employee_id')
                ->references('id')
                ->on('employees')
                ->cascadeOnDelete();

            $table->foreign('target_function_id')
                ->references('id')
                ->on('employee_functions')
                ->cascadeOnDelete();

            $table->foreign('training_manager_id')
                ->references('id')
                ->on('employees')
                ->cascadeOnDelete();

            $table->foreign('professional_experience_type_id')
                ->references('id')
                ->on('professional_experience_types')
                ->cascadeOnDelete();

            $table->comment('Training assignments for employees (Personnel)');
        });

        // Training content items in assignment (automatically pre-filled based on requirements)
        Schema::create('training_assignment_content_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('training_assignment_id');
            $table->unsignedBigInteger('training_content_type_id');
            $table->integer('required_repetitions'); // From requirements or modified by training manager
            $table->integer('completed_repetitions')->default(0);
            $table->text('modification_reason')->nullable(); // If training manager changed from default
            $table->timestamps();

            $table->foreign('training_assignment_id')
                ->references('id')
                ->on('training_assignments')
                ->cascadeOnDelete();

            $table->foreign('training_content_type_id')
                ->references('id')
                ->on('training_content_types')
                ->cascadeOnDelete();

            $table->comment('Training content items within assignments (Personnel)');
        });

        // Route/Location knowledge items in assignment
        Schema::create('training_assignment_route_location_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('training_assignment_id');
            $table->unsignedBigInteger('deployment_location_id'); // From which deployment location this requirement comes
            $table->unsignedBigInteger('training_route_id')->nullable();
            $table->unsignedBigInteger('training_route_section_id')->nullable(); // Optional section
            $table->unsignedBigInteger('training_location_id')->nullable();
            $table->unsignedBigInteger('learning_unit_type_id');
            $table->integer('required_repetitions'); // From requirements or modified
            $table->integer('completed_repetitions')->default(0);
            $table->boolean('applies_to_return_trip')->default(false); // For routes
            $table->text('modification_reason')->nullable();
            $table->timestamps();

            $table->foreign('training_assignment_id')
                ->references('id')
                ->on('training_assignments')
                ->cascadeOnDelete();

            $table->foreign('deployment_location_id')
                ->references('id')
                ->on('deployment_locations')
                ->cascadeOnDelete();

            $table->foreign('training_route_id')
                ->references('id')
                ->on('training_routes')
                ->nullOnDelete();

            $table->foreign('training_route_section_id')
                ->references('id')
                ->on('training_route_sections')
                ->nullOnDelete();

            $table->foreign('training_location_id')
                ->references('id')
                ->on('training_locations')
                ->nullOnDelete();

            $table->foreign('learning_unit_type_id')
                ->references('id')
                ->on('learning_unit_types')
                ->cascadeOnDelete();

            $table->comment('Route/location knowledge items in assignments (Personnel)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_assignment_route_location_items');
        Schema::dropIfExists('training_assignment_content_items');
        Schema::dropIfExists('training_assignments');
    }
};
