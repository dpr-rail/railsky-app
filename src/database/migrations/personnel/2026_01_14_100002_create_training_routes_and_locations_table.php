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
        // Training routes (independent from RailML infrastructure)
        Schema::create('training_routes', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Strecke Hamburg - Berlin"
            $table->string('code')->unique(); // e.g., "HH-B"
            $table->text('description')->nullable();
            $table->decimal('length_km', 8, 2)->nullable(); // Length in kilometers
            $table->json('metadata')->nullable(); // Up to 5+ custom metadata fields
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->comment('Training routes for route knowledge training (Personnel)');
        });

        // Training route sections (optional subdivisions)
        Schema::create('training_route_sections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('training_route_id');
            $table->string('name'); // e.g., "Abschnitt A"
            $table->string('code'); // e.g., "A"
            $table->integer('sequence')->default(0); // Order of sections
            $table->decimal('length_km', 8, 2)->nullable();
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('training_route_id')
                ->references('id')
                ->on('training_routes')
                ->cascadeOnDelete();

            $table->unique(['training_route_id', 'code'], 'route_section_code_unique');

            $table->comment('Optional sections within training routes (Personnel)');
        });

        // Training locations (stations, specific places)
        Schema::create('training_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Hauptbahnhof Hamburg"
            $table->string('code')->unique(); // e.g., "HH-HBF"
            $table->text('description')->nullable();
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->json('metadata')->nullable(); // Up to 5+ custom metadata fields
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->comment('Training locations for location knowledge training (Personnel)');
        });

        // Required route knowledge per deployment location (Einsatzstelle)
        Schema::create('deployment_location_route_requirements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('deployment_location_id'); // FK to deployment_locations
            $table->unsignedBigInteger('training_route_id')->nullable();
            $table->unsignedBigInteger('training_location_id')->nullable();
            $table->unsignedBigInteger('professional_experience_type_id');
            $table->integer('required_repetitions')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('deployment_location_id')
                ->references('id')
                ->on('deployment_locations')
                ->cascadeOnDelete();

            $table->foreign('training_route_id')
                ->references('id')
                ->on('training_routes')
                ->nullOnDelete();

            $table->foreign('training_location_id')
                ->references('id')
                ->on('training_locations')
                ->nullOnDelete();

            $table->foreign('professional_experience_type_id')
                ->references('id')
                ->on('professional_experience_types')
                ->cascadeOnDelete();

            $table->comment('Required route/location knowledge for deployment locations (Personnel)');
        });

        // Required learning units per route/location/deployment_location
        Schema::create('route_location_learning_requirements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('deployment_location_id')->nullable(); // Optional: specific to deployment location
            $table->unsignedBigInteger('training_route_id')->nullable();
            $table->unsignedBigInteger('training_location_id')->nullable();
            $table->unsignedBigInteger('learning_unit_type_id');
            $table->unsignedBigInteger('professional_experience_type_id');
            $table->integer('required_repetitions')->default(1);
            $table->boolean('applies_to_return_trip')->default(false); // For routes: separate requirement for return
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('deployment_location_id')
                ->references('id')
                ->on('deployment_locations')
                ->nullOnDelete();

            $table->foreign('training_route_id')
                ->references('id')
                ->on('training_routes')
                ->nullOnDelete();

            $table->foreign('training_location_id')
                ->references('id')
                ->on('training_locations')
                ->nullOnDelete();

            $table->foreign('learning_unit_type_id')
                ->references('id')
                ->on('learning_unit_types')
                ->cascadeOnDelete();

            $table->foreign('professional_experience_type_id')
                ->references('id')
                ->on('professional_experience_types')
                ->cascadeOnDelete();

            $table->comment('Required learning units for routes/locations (Personnel)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('route_location_learning_requirements');
        Schema::dropIfExists('deployment_location_route_requirements');
        Schema::dropIfExists('training_locations');
        Schema::dropIfExists('training_route_sections');
        Schema::dropIfExists('training_routes');
    }
};
