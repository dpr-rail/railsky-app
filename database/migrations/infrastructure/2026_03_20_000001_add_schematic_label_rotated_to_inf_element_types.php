<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds schematic_label_rotated flag to inf_element_types.
     *
     * When true, the name and km label of an element in the schematic Streckenband
     * are rendered rotated 90° parallel to the track (suitable for signals, signs).
     * When false, labels remain horizontal (suitable for mileposts, stations, etc.).
     */
    public function up(): void
    {
        Schema::table('inf_element_types', function (Blueprint $table) {
            $table->boolean('schematic_label_rotated')
                ->default(false)
                ->after('schematic_default_side')
                ->comment('Beschriftung im Streckenband 90° gedreht (parallel zum Gleis)');
        });

        // Signals and signs: labels rotated (parallel to track)
        DB::table('inf_element_types')
            ->whereIn('code', [
                'main_signal',
                'distant_signal',
                'shunting_signal',
                'speed_sign',
                'whistle_board',
                'other_signal',
            ])
            ->update(['schematic_label_rotated' => true]);
    }

    public function down(): void
    {
        Schema::table('inf_element_types', function (Blueprint $table) {
            $table->dropColumn('schematic_label_rotated');
        });
    }
};
