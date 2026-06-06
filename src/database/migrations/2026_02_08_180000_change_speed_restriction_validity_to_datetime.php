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
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('inf_speed_restrictions', function (Blueprint $table) {
            // Change date to datetime to include time
            $table->dateTime('valid_from')->nullable()->change();
            $table->dateTime('valid_to')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('inf_speed_restrictions', function (Blueprint $table) {
            $table->date('valid_from')->nullable()->change();
            $table->date('valid_to')->nullable()->change();
        });
    }
};
