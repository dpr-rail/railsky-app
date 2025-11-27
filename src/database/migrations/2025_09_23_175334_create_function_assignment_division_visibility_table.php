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
        Schema::create('function_assignment_division_visibility', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_function_assignment_id')->constrained()->onDelete('cascade');
            $table->foreignId('operational_division_id')->constrained()->onDelete('cascade');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            // Prevent duplicate visibility entries
            $table->unique(['employee_function_assignment_id', 'operational_division_id'], 'unique_function_division_visibility');

            // Indexes for performance
            $table->index(['employee_function_assignment_id', 'is_active']);
            $table->index(['operational_division_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('function_assignment_division_visibility');
    }
};
