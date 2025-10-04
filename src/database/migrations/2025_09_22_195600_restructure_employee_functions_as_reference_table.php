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
        // Drop the existing employee_functions table
        Schema::dropIfExists('employee_functions');

        // Create new employee_functions as reference table (like qualification_types)
        Schema::create('employee_functions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->json('required_qualifications')->nullable();
            $table->json('competencies')->nullable();
            $table->boolean('requires_medical_exam')->default(false);
            $table->json('required_medical_exam_types')->nullable();
            $table->boolean('is_safety_critical')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->index(['tenant_id', 'is_active']);
            $table->index(['tenant_id', 'code']);
        });

        // Create separate assignment table for employee-function relationships
        Schema::create('employee_function_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('employee_function_id');
            $table->date('assigned_at');
            $table->date('valid_until')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
            $table->foreign('employee_function_id')->references('id')->on('employee_functions')->onDelete('cascade');
            $table->index(['tenant_id', 'employee_id']);
            $table->index(['tenant_id', 'employee_function_id']);
            $table->unique(['employee_id', 'employee_function_id', 'assigned_at'], 'unique_employee_function_assignment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_function_assignments');
        Schema::dropIfExists('employee_functions');
    }
};
