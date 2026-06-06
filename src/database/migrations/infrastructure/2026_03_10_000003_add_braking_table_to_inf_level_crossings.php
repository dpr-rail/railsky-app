<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_level_crossings', function (Blueprint $table) {
            // Bremstafel der Strecke nach BÜV NE Anlage 5 (700/400/200/100 m)
            $table->unsignedSmallInteger('braking_table_m')->default(700)->after('remarks');
        });
    }

    public function down(): void
    {
        Schema::table('inf_level_crossings', function (Blueprint $table) {
            $table->dropColumn('braking_table_m');
        });
    }
};
