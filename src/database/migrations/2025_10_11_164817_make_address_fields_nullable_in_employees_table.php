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
            $table->string('street', 255)->nullable()->change();
            $table->string('house_number', 255)->nullable()->change();
            $table->string('postal_code', 255)->nullable()->change();
            $table->string('city', 255)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('street', 255)->nullable(false)->change();
            $table->string('house_number', 255)->nullable(false)->change();
            $table->string('postal_code', 255)->nullable(false)->change();
            $table->string('city', 255)->nullable(false)->change();
        });
    }
};
