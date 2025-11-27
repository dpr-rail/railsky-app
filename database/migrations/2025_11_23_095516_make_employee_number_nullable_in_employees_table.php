<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Make all configurable employee fields nullable.
     * Only first_name, last_name, and operational_division_id should remain NOT NULL.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            // Make all configurable fields nullable
            // These fields can be configured as required/optional/hidden per tenant/function

            $table->dropUnique(['employee_number']);
            $table->string('employee_number')->nullable()->unique()->change();

            $table->date('birth_date')->nullable()->change();
            $table->string('gender')->nullable()->change();
            $table->string('country')->nullable()->change();
            $table->date('entry_date')->nullable()->change();
            $table->string('employment_type')->nullable()->change();
            $table->string('contract_type')->nullable()->change();
            $table->decimal('weekly_hours', 5, 2)->nullable()->change();
            $table->integer('vacation_days')->nullable()->change();
            $table->string('position')->nullable()->change();
            $table->string('status')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            // Revert all fields to NOT NULL
            $table->dropUnique(['employee_number']);
            $table->string('employee_number')->unique()->change();

            $table->date('birth_date')->nullable(false)->change();
            $table->string('gender')->nullable(false)->change();
            $table->string('country')->nullable(false)->default('Germany')->change();
            $table->date('entry_date')->nullable(false)->change();
            $table->string('employment_type')->nullable(false)->change();
            $table->string('contract_type')->nullable(false)->change();
            $table->decimal('weekly_hours', 5, 2)->nullable(false)->change();
            $table->integer('vacation_days')->nullable(false)->change();
            $table->string('position')->nullable(false)->change();
            $table->string('status')->nullable(false)->change();
        });
    }
};
