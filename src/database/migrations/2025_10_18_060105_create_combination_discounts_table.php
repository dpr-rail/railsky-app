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
        Schema::create('combination_discounts', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "EVU + EIU Combo"
            $table->text('description')->nullable();
            $table->integer('min_modules')->default(2); // Minimum number of modules required
            $table->enum('discount_type', ['percentage', 'fixed'])->default('percentage');
            $table->decimal('discount_value', 10, 2); // Percentage or fixed amount in EUR
            $table->boolean('is_active')->default(true);
            $table->date('valid_from')->nullable();
            $table->date('valid_until')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Pivot table for which modules are included in the combination
        Schema::create('combination_discount_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('combination_discount_id')->constrained()->onDelete('cascade');
            $table->string('module_code'); // References billable_items.code
            $table->foreign('module_code')->references('code')->on('billable_items')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['combination_discount_id', 'module_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('combination_discount_modules');
        Schema::dropIfExists('combination_discounts');
    }
};
