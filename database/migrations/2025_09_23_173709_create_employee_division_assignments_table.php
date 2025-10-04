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
        Schema::create('employee_division_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->foreignId('operational_division_id')->constrained()->onDelete('cascade');
            $table->foreignId('deployment_location_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('supervisor_id')->nullable()->constrained('employees')->onDelete('set null');
            $table->string('role')->nullable(); // Role within this division
            $table->decimal('fte', 3, 2)->default(1.00); // Full-time equivalent (0.0 - 1.0)
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('is_primary')->default(false); // Primary assignment
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->unique(['employee_id', 'operational_division_id', 'start_date'], 'unique_employee_division_period');
            $table->index(['employee_id', 'is_active']);
            $table->index(['operational_division_id', 'is_active']);
            $table->index(['is_primary', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_division_assignments');
    }
};
