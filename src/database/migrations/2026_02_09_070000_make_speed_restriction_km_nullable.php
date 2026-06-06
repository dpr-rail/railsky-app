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
            $table->decimal('km_from', 10, 3)->nullable()->change();
            $table->decimal('km_to', 10, 3)->nullable()->change();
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
            $table->decimal('km_from', 10, 3)->nullable(false)->change();
            $table->decimal('km_to', 10, 3)->nullable(false)->change();
        });
    }
};
