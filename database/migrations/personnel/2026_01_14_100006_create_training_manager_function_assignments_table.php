<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * This table allows Tenant-Admin to assign Training Managers to specific functions.
     * Training Managers will only see trainees who are training for their assigned functions.
     */
    public function up(): void
    {
        Schema::create('training_manager_function_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id'); // Training Manager User
            $table->unsignedBigInteger('employee_function_id'); // Function (e.g., "Triebfahrzeugführer", "Kundenbetreuer")
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();

            $table->foreign('employee_function_id')
                ->references('id')
                ->on('employee_functions')
                ->cascadeOnDelete();

            $table->unique(['user_id', 'employee_function_id'], 'tm_function_unique');

            $table->comment('Assigns Training Managers to functions they can supervise (Personnel)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_manager_function_assignments');
    }
};
