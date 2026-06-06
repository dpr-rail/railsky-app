<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Seeds default element types as system types that can be customized by tenants.
     */
    public function up(): void
    {
        $now = now();

        // Root categories
        $categories = [
            ['id' => 1, 'parent_id' => null, 'code' => 'track_infrastructure', 'name_de' => 'Gleisinfrastruktur', 'name_en' => 'Track Infrastructure', 'icon' => 'heroicon-o-arrows-right-left', 'color' => '#3B82F6', 'sort_order' => 1],
            ['id' => 2, 'parent_id' => null, 'code' => 'signaling', 'name_de' => 'Signaltechnik', 'name_en' => 'Signaling', 'icon' => 'heroicon-o-signal', 'color' => '#EF4444', 'sort_order' => 2],
            ['id' => 3, 'parent_id' => null, 'code' => 'civil_structures', 'name_de' => 'Ingenieurbauwerke', 'name_en' => 'Civil Structures', 'icon' => 'heroicon-o-building-office', 'color' => '#8B5CF6', 'sort_order' => 3],
            ['id' => 4, 'parent_id' => null, 'code' => 'track_geometry', 'name_de' => 'Gleisgeometrie', 'name_en' => 'Track Geometry', 'icon' => 'heroicon-o-chart-bar', 'color' => '#F59E0B', 'sort_order' => 4],
            ['id' => 5, 'parent_id' => null, 'code' => 'electrification', 'name_de' => 'Elektrifizierung', 'name_en' => 'Electrification', 'icon' => 'heroicon-o-bolt', 'color' => '#10B981', 'sort_order' => 5],
        ];

        // Track Infrastructure subtypes
        $trackTypes = [
            ['id' => 10, 'parent_id' => 1, 'code' => 'operational_point', 'name_de' => 'Betriebsstelle', 'name_en' => 'Operational Point', 'icon' => 'heroicon-o-map-pin', 'railml_type' => 'OperationalPoint', 'is_point_element' => true, 'sort_order' => 1],
            ['id' => 11, 'parent_id' => 1, 'code' => 'track', 'name_de' => 'Gleis', 'name_en' => 'Track', 'icon' => 'heroicon-o-minus', 'railml_type' => 'Track', 'is_point_element' => false, 'sort_order' => 2],
            ['id' => 12, 'parent_id' => 1, 'code' => 'switch', 'name_de' => 'Weiche', 'name_en' => 'Switch', 'icon' => 'heroicon-o-arrows-pointing-out', 'railml_type' => 'SwitchIS', 'is_point_element' => true, 'sort_order' => 3],
            ['id' => 13, 'parent_id' => 1, 'code' => 'crossing', 'name_de' => 'Kreuzung', 'name_en' => 'Crossing', 'icon' => 'heroicon-o-plus', 'railml_type' => 'Crossing', 'is_point_element' => true, 'sort_order' => 4],
            ['id' => 14, 'parent_id' => 1, 'code' => 'buffer_stop', 'name_de' => 'Prellbock', 'name_en' => 'Buffer Stop', 'icon' => 'heroicon-o-stop', 'railml_type' => 'BufferStop', 'is_point_element' => true, 'sort_order' => 5],
            ['id' => 15, 'parent_id' => 1, 'code' => 'platform', 'name_de' => 'Bahnsteig', 'name_en' => 'Platform', 'icon' => 'heroicon-o-user-group', 'railml_type' => 'Platform', 'is_point_element' => false, 'sort_order' => 6],
            ['id' => 16, 'parent_id' => 1, 'code' => 'level_crossing', 'name_de' => 'Bahnübergang', 'name_en' => 'Level Crossing', 'icon' => 'heroicon-o-exclamation-triangle', 'railml_type' => 'LevelCrossingIS', 'is_point_element' => true, 'sort_order' => 7],
        ];

        // Signaling subtypes
        $signalingTypes = [
            ['id' => 20, 'parent_id' => 2, 'code' => 'main_signal', 'name_de' => 'Hauptsignal', 'name_en' => 'Main Signal', 'icon' => 'heroicon-o-signal', 'railml_type' => 'SignalIS', 'is_point_element' => true, 'sort_order' => 1],
            ['id' => 21, 'parent_id' => 2, 'code' => 'distant_signal', 'name_de' => 'Vorsignal', 'name_en' => 'Distant Signal', 'icon' => 'heroicon-o-signal', 'railml_type' => 'SignalIS', 'is_point_element' => true, 'sort_order' => 2],
            ['id' => 22, 'parent_id' => 2, 'code' => 'shunting_signal', 'name_de' => 'Rangiersignal', 'name_en' => 'Shunting Signal', 'icon' => 'heroicon-o-signal', 'railml_type' => 'SignalIS', 'is_point_element' => true, 'sort_order' => 3],
            ['id' => 23, 'parent_id' => 2, 'code' => 'speed_sign', 'name_de' => 'Geschwindigkeitstafel', 'name_en' => 'Speed Sign', 'icon' => 'heroicon-o-clock', 'railml_type' => 'SignalSpeed', 'is_point_element' => true, 'sort_order' => 4],
            ['id' => 24, 'parent_id' => 2, 'code' => 'whistle_board', 'name_de' => 'Pfeiftafel', 'name_en' => 'Whistle Board', 'icon' => 'heroicon-o-speaker-wave', 'railml_type' => 'SignalLevelCrossing', 'is_point_element' => true, 'sort_order' => 5],
            ['id' => 25, 'parent_id' => 2, 'code' => 'milepost', 'name_de' => 'Kilometertafel', 'name_en' => 'Milepost', 'icon' => 'heroicon-o-hashtag', 'railml_type' => 'SignalMilepost', 'is_point_element' => true, 'sort_order' => 6],
            ['id' => 26, 'parent_id' => 2, 'code' => 'other_signal', 'name_de' => 'Sonstiges Signal', 'name_en' => 'Other Signal', 'icon' => 'heroicon-o-information-circle', 'railml_type' => 'SignalIS', 'is_point_element' => true, 'sort_order' => 99],
        ];

        // Civil Structures subtypes
        $civilTypes = [
            ['id' => 30, 'parent_id' => 3, 'code' => 'bridge', 'name_de' => 'Brücke', 'name_en' => 'Bridge', 'icon' => 'heroicon-o-building-library', 'railml_type' => 'OverCrossing', 'is_point_element' => false, 'sort_order' => 1],
            ['id' => 31, 'parent_id' => 3, 'code' => 'tunnel', 'name_de' => 'Tunnel', 'name_en' => 'Tunnel', 'icon' => 'heroicon-o-moon', 'railml_type' => 'UnderCrossing', 'is_point_element' => false, 'sort_order' => 2],
            ['id' => 32, 'parent_id' => 3, 'code' => 'culvert', 'name_de' => 'Durchlass', 'name_en' => 'Culvert', 'icon' => 'heroicon-o-arrows-up-down', 'railml_type' => 'UnderCrossing', 'is_point_element' => false, 'sort_order' => 3],
            ['id' => 33, 'parent_id' => 3, 'code' => 'retaining_wall', 'name_de' => 'Stützbauwerk', 'name_en' => 'Retaining Wall', 'icon' => 'heroicon-o-squares-2x2', 'railml_type' => null, 'is_point_element' => false, 'sort_order' => 4],
            ['id' => 34, 'parent_id' => 3, 'code' => 'embankment', 'name_de' => 'Damm/Einschnitt', 'name_en' => 'Embankment/Cutting', 'icon' => 'heroicon-o-chart-bar', 'railml_type' => null, 'is_point_element' => false, 'sort_order' => 5],
        ];

        // Track Geometry subtypes
        $geometryTypes = [
            ['id' => 40, 'parent_id' => 4, 'code' => 'gradient_change', 'name_de' => 'Neigungsänderung', 'name_en' => 'Gradient Change', 'icon' => 'heroicon-o-arrow-trending-up', 'railml_type' => 'GradientCurve', 'is_point_element' => true, 'sort_order' => 1],
            ['id' => 41, 'parent_id' => 4, 'code' => 'curve_start', 'name_de' => 'Bogenanfang', 'name_en' => 'Curve Start', 'icon' => 'heroicon-o-arrow-uturn-right', 'railml_type' => 'HorizontalCurve', 'is_point_element' => true, 'sort_order' => 2],
            ['id' => 42, 'parent_id' => 4, 'code' => 'curve_end', 'name_de' => 'Bogenende', 'name_en' => 'Curve End', 'icon' => 'heroicon-o-arrow-right', 'railml_type' => 'HorizontalCurve', 'is_point_element' => true, 'sort_order' => 3],
        ];

        // Electrification subtypes
        $electrificationTypes = [
            ['id' => 50, 'parent_id' => 5, 'code' => 'catenary_section', 'name_de' => 'Fahrleitungsabschnitt', 'name_en' => 'Catenary Section', 'icon' => 'heroicon-o-bolt', 'railml_type' => 'ElectrificationSection', 'is_point_element' => false, 'sort_order' => 1],
            ['id' => 51, 'parent_id' => 5, 'code' => 'neutral_section', 'name_de' => 'Schutzstrecke', 'name_en' => 'Neutral Section', 'icon' => 'heroicon-o-shield-exclamation', 'railml_type' => 'PhaseSeparationSection', 'is_point_element' => false, 'sort_order' => 2],
            ['id' => 52, 'parent_id' => 5, 'code' => 'system_separation', 'name_de' => 'Systemtrennstelle', 'name_en' => 'System Separation', 'icon' => 'heroicon-o-scissors', 'railml_type' => 'SystemSeparationSection', 'is_point_element' => false, 'sort_order' => 3],
        ];

        // Combine all types
        $allTypes = array_merge($categories, $trackTypes, $signalingTypes, $civilTypes, $geometryTypes, $electrificationTypes);

        // Insert all types
        foreach ($allTypes as $type) {
            DB::table('inf_element_types')->insert([
                'id' => $type['id'],
                'parent_id' => $type['parent_id'],
                'code' => $type['code'],
                'name_de' => $type['name_de'],
                'name_en' => $type['name_en'] ?? null,
                'icon' => $type['icon'] ?? null,
                'color' => $type['color'] ?? null,
                'railml_type' => $type['railml_type'] ?? null,
                'is_point_element' => $type['is_point_element'] ?? true,
                'is_system_type' => true,
                'is_active' => true,
                'sort_order' => $type['sort_order'] ?? 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Reset the PostgreSQL sequence to avoid conflicts (not needed for SQLite)
        if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("SELECT setval('inf_element_types_id_seq', (SELECT MAX(id) FROM inf_element_types))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('inf_element_types')->where('is_system_type', true)->delete();
    }
};
