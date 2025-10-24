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
        Schema::table('employees', function (Blueprint $table) {
            $table->string('jru_number', 6)
                  ->nullable()
                  ->after('employee_number')
                  ->comment('JRU Number for additional certificates (max 6 digits)');

            $table->index('jru_number');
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

        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex(['jru_number']);
            $table->dropColumn('jru_number');
        });
    }
};
