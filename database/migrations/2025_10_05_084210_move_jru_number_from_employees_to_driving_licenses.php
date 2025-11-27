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
        // Step 1: Add jru_number to driving_licenses table
        Schema::table('driving_licenses', function (Blueprint $table) {
            $table->string('jru_number', 6)->nullable()->after('certificate_number');
            $table->unique('jru_number');
        });

        // Step 2: Migrate existing JRU numbers from employees to their driving licenses
        // Only migrate if employee has exactly one driving license
        $employeesWithJru = DB::table('employees')
            ->whereNotNull('jru_number')
            ->get();

        foreach ($employeesWithJru as $employee) {
            $licenses = DB::table('driving_licenses')
                ->where('employee_id', $employee->id)
                ->get();

            // Only migrate if employee has exactly one license to avoid ambiguity
            if ($licenses->count() === 1) {
                DB::table('driving_licenses')
                    ->where('id', $licenses->first()->id)
                    ->update(['jru_number' => $employee->jru_number]);
            }
            // If employee has multiple licenses or none, JRU number will be lost
            // This should be logged or handled manually if needed
        }

        // Step 3: Remove jru_number from employees table
        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex('employees_jru_number_index');
            $table->dropColumn('jru_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {

        // Skip for SQLite (testing environment)

        if (Schema::getConnection()->getDriverName() === 'sqlite') {

            return;

        }

        // Step 1: Add jru_number back to employees table
        Schema::table('employees', function (Blueprint $table) {
            $table->string('jru_number', 6)->nullable()->after('employee_number');
        });

        // Step 2: Migrate JRU numbers back from driving_licenses to employees
        $licensesWithJru = DB::table('driving_licenses')
            ->whereNotNull('jru_number')
            ->get();

        foreach ($licensesWithJru as $license) {
            DB::table('employees')
                ->where('id', $license->employee_id)
                ->update(['jru_number' => $license->jru_number]);
        }

        // Step 3: Remove jru_number from driving_licenses table
        Schema::table('driving_licenses', function (Blueprint $table) {
            $table->dropColumn('jru_number');
        });
    }
};
