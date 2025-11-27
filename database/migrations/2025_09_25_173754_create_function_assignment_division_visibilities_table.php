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
        Schema::create('function_assignment_division_visibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_function_assignment_id')->constrained()->onDelete('cascade');
            $table->foreignId('operational_division_id')->constrained()->onDelete('cascade');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            // Ensure unique combination
            $table->unique(['employee_function_assignment_id', 'operational_division_id'], 'func_assign_div_vis_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('function_assignment_division_visibilities');
    }
};
