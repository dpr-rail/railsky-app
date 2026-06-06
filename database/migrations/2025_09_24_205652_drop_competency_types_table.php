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
        // In SQLite (test env): the migration that updates employee_qualifications to reference
        // qualification_types instead of competency_types skips SQLite. Dropping competency_types
        // here would leave a dangling FK on employee_qualifications, causing any DELETE on that
        // table (even cascaded ones) to fail with "no such table". Keep the table as a stub.
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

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
