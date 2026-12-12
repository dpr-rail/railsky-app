<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings') || Schema::hasColumn('settings', 'reservail_settings')) {
            return;
        }

        // The PostgreSQL schema dump still has the pre-rename column; keep its data.
        if (Schema::hasColumn('settings', 'trassenflix_settings')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->renameColumn('trassenflix_settings', 'reservail_settings');
            });

            return;
        }

        Schema::table('settings', function (Blueprint $table) {
            $table->json('reservail_settings')->nullable();
        });
    }

    public function down(): void
    {
        // Intentionally empty: the column is part of the current schema.
    }
};
