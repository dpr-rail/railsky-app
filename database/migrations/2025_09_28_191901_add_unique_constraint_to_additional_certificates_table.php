<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add partial unique index for PostgreSQL to ensure only one valid certificate per employee
        DB::statement('CREATE UNIQUE INDEX unique_valid_certificate_per_employee ON additional_certificates (employee_id) WHERE status = \'valid\'');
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

        DB::statement('DROP INDEX IF EXISTS unique_valid_certificate_per_employee');
    }
};
