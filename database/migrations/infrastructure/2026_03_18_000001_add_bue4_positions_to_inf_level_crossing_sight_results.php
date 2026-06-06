<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds Bü4 Pfeiftafel positions to sight results.
 *
 * Per direction there can be up to 2 Bü4 positions:
 * - bue4_near_current_km: closer to BÜ (vSt=10 for public road)
 * - bue4_far_current_km: further from BÜ (vSt=50 for public road)
 * For Privatweg/Fußweg only the near position is populated.
 *
 * Module: Infrastructure | Feature: inf_level_crossing
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_level_crossing_sight_results', function (Blueprint $table) {
            $table->decimal('bue4_near_current_km', 10, 3)->nullable()
                ->after('lf7_bue_current_km')
                ->comment('Bü4 Pfeiftafel near (vSt=10 / einz. Tafel für Privatweg/Fußweg) – km-Position');
            $table->decimal('bue4_far_current_km', 10, 3)->nullable()
                ->after('bue4_near_current_km')
                ->comment('Bü4 Pfeiftafel far (vSt=50, nur für öffentliche Straße) – km-Position');
        });
    }

    public function down(): void
    {
        Schema::table('inf_level_crossing_sight_results', function (Blueprint $table) {
            $table->dropColumn(['bue4_near_current_km', 'bue4_far_current_km']);
        });
    }
};
