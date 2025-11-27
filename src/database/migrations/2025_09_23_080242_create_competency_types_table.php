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
        Schema::create('competency_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_function_id')->constrained()->onDelete('cascade');
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('name_de')->nullable();
            $table->text('description')->nullable();
            $table->string('category', 100)->nullable();
            $table->integer('validity_months')->nullable();
            $table->boolean('requires_medical')->default(false);
            $table->boolean('requires_exam')->default(false);
            $table->json('requirements')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_mandatory')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['employee_function_id', 'is_active']);
            $table->index(['is_mandatory', 'is_active']);
            $table->index('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('competency_types');
    }
};
