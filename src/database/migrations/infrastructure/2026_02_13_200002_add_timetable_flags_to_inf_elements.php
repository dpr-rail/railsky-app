<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_elements', function (Blueprint $table) {
            $table->boolean('allows_crossing')->default(true)->after('is_active')
                ->comment('Whether train crossings are possible at this operational point');
            $table->boolean('allows_overtaking')->default(true)->after('allows_crossing')
                ->comment('Whether train overtakings are possible at this operational point');
        });
    }

    public function down(): void
    {
        Schema::table('inf_elements', function (Blueprint $table) {
            $table->dropColumn(['allows_crossing', 'allows_overtaking']);
        });
    }
};
