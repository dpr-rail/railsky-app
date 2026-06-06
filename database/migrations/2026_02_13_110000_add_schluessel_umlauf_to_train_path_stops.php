<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inf_train_path_stops')) {
            return;
        }
        Schema::table('inf_train_path_stops', function (Blueprint $table) {
            $table->string('schluessel_umlauf', 100)->nullable()->after('zlm_text')
                ->comment('Schlüsselumlauf (Streckenschlüssel aufnehmen/abgeben) als Freitext, z.B. "SK1 auf" oder "SK2 ab".');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('inf_train_path_stops')) {
            return;
        }
        Schema::table('inf_train_path_stops', function (Blueprint $table) {
            $table->dropColumn('schluessel_umlauf');
        });
    }
};
