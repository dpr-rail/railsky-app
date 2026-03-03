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
        // Learning records for training content
        Schema::create('training_content_learning_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('training_assignment_id');
            $table->unsignedBigInteger('training_assignment_content_item_id');
            $table->unsignedBigInteger('trainee_employee_id');
            $table->unsignedBigInteger('trainer_employee_id')->nullable(); // Internal trainer
            $table->string('external_trainer_name')->nullable(); // External trainer
            $table->string('external_trainer_company')->nullable();
            $table->binary('external_trainer_signature')->nullable(); // Signature image
            $table->date('completed_date');
            $table->enum('status', ['pending_confirmation', 'confirmed', 'rejected'])->default('pending_confirmation');
            $table->text('trainee_notes')->nullable();
            $table->text('trainer_notes')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('training_assignment_id')
                ->references('id')
                ->on('training_assignments')
                ->cascadeOnDelete();

            $table->foreign('training_assignment_content_item_id', 'content_item_fk')
                ->references('id')
                ->on('training_assignment_content_items')
                ->cascadeOnDelete();

            $table->foreign('trainee_employee_id')
                ->references('id')
                ->on('employees')
                ->cascadeOnDelete();

            $table->foreign('trainer_employee_id')
                ->references('id')
                ->on('employees')
                ->nullOnDelete();

            $table->comment('Learning records for training content (Personnel)');
        });

        // Learning records for route/location knowledge
        Schema::create('training_route_location_learning_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('training_assignment_id');
            $table->unsignedBigInteger('training_assignment_route_location_item_id');
            $table->unsignedBigInteger('training_route_section_id')->nullable(); // Specific section if applicable
            $table->unsignedBigInteger('trainee_employee_id');
            $table->unsignedBigInteger('trainer_employee_id')->nullable();
            $table->string('external_trainer_name')->nullable();
            $table->string('external_trainer_company')->nullable();
            $table->binary('external_trainer_signature')->nullable();
            $table->date('completed_date');
            $table->boolean('is_return_trip')->default(false); // For routes
            $table->enum('status', ['pending_confirmation', 'confirmed', 'rejected'])->default('pending_confirmation');
            $table->text('trainee_notes')->nullable();
            $table->text('trainer_notes')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('training_assignment_id')
                ->references('id')
                ->on('training_assignments')
                ->cascadeOnDelete();

            $table->foreign('training_assignment_route_location_item_id', 'route_location_item_fk')
                ->references('id')
                ->on('training_assignment_route_location_items')
                ->cascadeOnDelete();

            $table->foreign('training_route_section_id')
                ->references('id')
                ->on('training_route_sections')
                ->nullOnDelete();

            $table->foreign('trainee_employee_id')
                ->references('id')
                ->on('employees')
                ->cascadeOnDelete();

            $table->foreign('trainer_employee_id')
                ->references('id')
                ->on('employees')
                ->nullOnDelete();

            $table->comment('Learning records for route/location knowledge (Personnel)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_route_location_learning_records');
        Schema::dropIfExists('training_content_learning_records');
    }
};
