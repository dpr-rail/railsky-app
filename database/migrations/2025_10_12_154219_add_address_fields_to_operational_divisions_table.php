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
        Schema::table('operational_divisions', function (Blueprint $table) {
            $table->string('street')->nullable()->after('description');
            $table->string('house_number', 20)->nullable()->after('street');
            $table->string('postal_code', 20)->nullable()->after('house_number');
            $table->string('city')->nullable()->after('postal_code');
            $table->string('country')->default('Deutschland')->after('city');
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

        Schema::table('operational_divisions', function (Blueprint $table) {
            $table->dropColumn(['street', 'house_number', 'postal_code', 'city', 'country']);
        });
    }
};
