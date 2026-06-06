<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds Lf 7 and Lf 7+BÜ speed fields to sight results.
 *
 * lf7_current_speed_kmh:      same value as lf6 (= VEÜ am BÜ)
 * lf7_bue_current_speed_kmh:  Trassierungsgeschwindigkeit (= line speed, i.d.R. 50)
 * Analogous "improved" variants added for completeness.
 *
 * Module: Infrastructure | Feature: inf_level_crossing
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_level_crossing_sight_results', function (Blueprint $table) {
            $table->integer('lf7_current_speed_kmh')->nullable()
                ->after('lf7_current_dist_m')
                ->comment('Lf 7 Geschwindigkeit [km/h] – gleich wie Lf 6 (= VEÜ am BÜ)');

            $table->integer('lf7_bue_current_speed_kmh')->nullable()
                ->after('lf7_bue_current_km')
                ->comment('Lf 7 + Zusatzschild BÜ – Trassierungsgeschwindigkeit [km/h], i.d.R. 50');

            $table->integer('lf7_improved_speed_kmh')->nullable()
                ->after('lf7_improved_dist_m')
                ->comment('Lf 7 Geschwindigkeit nach Sichtverbesserung [km/h]');

            $table->integer('lf7_bue_improved_speed_kmh')->nullable()
                ->after('lf7_bue_improved_km')
                ->comment('Lf 7 + Zusatzschild BÜ – Trassierungsgeschwindigkeit nach Sichtverbesserung [km/h]');
        });
    }

    public function down(): void
    {
        Schema::table('inf_level_crossing_sight_results', function (Blueprint $table) {
            $table->dropColumn([
                'lf7_current_speed_kmh',
                'lf7_bue_current_speed_kmh',
                'lf7_improved_speed_kmh',
                'lf7_bue_improved_speed_kmh',
            ]);
        });
    }
};
