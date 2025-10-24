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
        Schema::table('employee_function_assignments', function (Blueprint $table) {
            $table->foreignId('operational_division_id')->nullable()->after('employee_function_id')->constrained()->onDelete('cascade');
            $table->index(['employee_id', 'operational_division_id', 'is_active']);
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

        Schema::table('employee_function_assignments', function (Blueprint $table) {
            $table->dropForeign(['operational_division_id']);
            $table->dropIndex(['employee_id', 'operational_division_id', 'is_active']);
            $table->dropColumn('operational_division_id');
        });
    }
};
