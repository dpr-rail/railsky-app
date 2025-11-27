<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_field_requirements', function (Blueprint $table) {
            $table->id();

            // Scope: tenant-wide OR function-specific
            $table->foreignId('employee_function_id')->nullable()->constrained()->onDelete('cascade');

            // Field configuration
            $table->string('field_name'); // e.g., 'title', 'birth_place', 'mobile', 'passport_photo'
            $table->enum('requirement_level', ['hidden', 'optional', 'required'])->default('optional');

            // Display order
            $table->integer('display_order')->default(0);

            // Metadata
            $table->text('description')->nullable();
            $table->json('validation_rules')->nullable(); // Additional validation rules

            $table->timestamps();

            // Unique constraint: one configuration per field per scope
            // If employee_function_id is NULL, it's tenant-wide
            // If employee_function_id is set, it's function-specific
            $table->unique(['field_name', 'employee_function_id'], 'unique_field_per_scope');

            $table->index('field_name');
            $table->index('employee_function_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_field_requirements');
    }
};
