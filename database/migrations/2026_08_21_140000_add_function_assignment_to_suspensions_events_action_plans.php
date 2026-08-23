<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nullable = applies employee-wide (unchanged current behaviour). A non-null value
        // restricts the record to one specific function assignment of the employee, e.g. a
        // suspension that only affects the employee's Triebfahrzeugführer function while their
        // other function remains unaffected.
        Schema::table('employee_suspensions', function (Blueprint $table) {
            $table->foreignId('employee_function_assignment_id')->nullable()
                ->after('employee_id')->constrained()->nullOnDelete();
        });

        Schema::table('security_event_involved_persons', function (Blueprint $table) {
            $table->foreignId('employee_function_assignment_id')->nullable()
                ->after('employee_id')->constrained()->nullOnDelete();
        });

        Schema::table('employee_action_plans', function (Blueprint $table) {
            $table->foreignId('employee_function_assignment_id')->nullable()
                ->after('employee_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employee_suspensions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_function_assignment_id');
        });

        Schema::table('security_event_involved_persons', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_function_assignment_id');
        });

        Schema::table('employee_action_plans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_function_assignment_id');
        });
    }
};
