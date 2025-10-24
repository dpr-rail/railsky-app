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
        Schema::table('qualification_types', function (Blueprint $table) {
            $table->enum('additional_certificate_section', ['vehicles', 'infrastructure'])
                  ->nullable()
                  ->after('category')
                  ->comment('Section for additional certificates: vehicles or infrastructure');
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

        Schema::table('qualification_types', function (Blueprint $table) {
            $table->dropColumn('additional_certificate_section');
        });
    }
};
