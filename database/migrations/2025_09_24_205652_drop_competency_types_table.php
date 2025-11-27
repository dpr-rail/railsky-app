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
        // Drop the competency_types table as data has been migrated to qualification_types
        Schema::dropIfExists('competency_types');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recreate the competency_types table structure for rollback
        Schema::create('competency_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_function_id')->nullable();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('name_de')->nullable();
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->integer('validity_months')->nullable();
            $table->boolean('requires_medical')->default(false);
            $table->boolean('requires_exam')->default(false);
            $table->json('requirements')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_mandatory')->default(false);
            $table->integer('sort_order')->default(0);
            $table->string('additional_certificate_section')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['employee_function_id']);
            $table->index(['is_active']);
            $table->index(['category']);
        });

        // Note: Data would need to be migrated back from qualification_types
        // This is intentionally left empty as the data is now in qualification_types
    }
};
