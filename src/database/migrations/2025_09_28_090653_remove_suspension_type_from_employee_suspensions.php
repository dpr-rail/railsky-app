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
        Schema::table('employee_suspensions', function (Blueprint $table) {
            // Remove the old suspension_type column since we now use suspension_reason_id
            $table->dropColumn('suspension_type');

            // Also remove the old reason column since we now use suspension_reason_id
            $table->dropColumn('reason');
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

        Schema::table('employee_suspensions', function (Blueprint $table) {
            $table->string('suspension_type')->nullable();
            $table->text('reason')->nullable();
        });
    }
};
