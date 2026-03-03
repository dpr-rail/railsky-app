<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Seeds default RailML-based attributes for element types.
     */
    public function up(): void
    {
        $now = now();

        // Attributes for Switch (Weiche) - element_type_id = 12
        $switchAttributes = [
            ['code' => 'switch_type', 'label_de' => 'Weichentyp', 'label_en' => 'Switch Type', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'SwitchIS.type', 'enum_options' => json_encode([
                ['value' => 'ordinarySwitch', 'label_de' => 'Einfache Weiche', 'label_en' => 'Ordinary Switch'],
                ['value' => 'doubleSwitchCrossing', 'label_de' => 'Doppelte Kreuzungsweiche', 'label_en' => 'Double Switch Crossing'],
                ['value' => 'singleSwitchCrossing', 'label_de' => 'Einfache Kreuzungsweiche', 'label_en' => 'Single Switch Crossing'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'branch_course', 'label_de' => 'Abzweigrichtung', 'label_en' => 'Branch Course', 'data_type' => 'enum', 'is_required' => false, 'railml_source' => 'SwitchIS.branchCourse', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Links', 'label_en' => 'Left'],
                ['value' => 'right', 'label_de' => 'Rechts', 'label_en' => 'Right'],
            ]), 'display_order' => 2],
            ['code' => 'tangent_length_m', 'label_de' => 'Tangentenlänge (m)', 'label_en' => 'Tangent Length (m)', 'data_type' => 'decimal', 'decimal_places' => 2, 'railml_source' => 'SwitchIS.tangentLength', 'display_order' => 3],
            ['code' => 'branch_speed_kmh', 'label_de' => 'Abzweiggeschwindigkeit (km/h)', 'label_en' => 'Branching Speed (km/h)', 'data_type' => 'integer', 'railml_source' => 'SwitchCrossingBranch.branchingSpeed', 'display_order' => 4, 'show_in_vzg' => true],
            ['code' => 'branch_radius_m', 'label_de' => 'Abzweigradius (m)', 'label_en' => 'Branch Radius (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'SwitchCrossingBranch.radius', 'display_order' => 5],
        ];

        // Attributes for Level Crossing (Bahnübergang) - element_type_id = 16
        $levelCrossingAttributes = [
            ['code' => 'road_name', 'label_de' => 'Straßenname', 'label_en' => 'Road Name', 'data_type' => 'string', 'railml_source' => 'crossedElement.name', 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'road_type', 'label_de' => 'Straßentyp', 'label_en' => 'Road Type', 'data_type' => 'enum', 'railml_source' => 'crossedElement.type', 'enum_options' => json_encode([
                ['value' => 'motorway', 'label_de' => 'Autobahn', 'label_en' => 'Motorway'],
                ['value' => 'primaryRoad', 'label_de' => 'Bundesstraße', 'label_en' => 'Primary Road'],
                ['value' => 'secondaryRoad', 'label_de' => 'Landstraße', 'label_en' => 'Secondary Road'],
                ['value' => 'tertiaryRoad', 'label_de' => 'Gemeindestraße', 'label_en' => 'Tertiary Road'],
                ['value' => 'footway', 'label_de' => 'Fußweg', 'label_en' => 'Footway'],
                ['value' => 'cycleway', 'label_de' => 'Radweg', 'label_en' => 'Cycleway'],
                ['value' => 'permissiveRoad', 'label_de' => 'Wirtschaftsweg', 'label_en' => 'Permissive Road'],
            ]), 'display_order' => 2],
            ['code' => 'has_active_protection', 'label_de' => 'Technisch gesichert', 'label_en' => 'Has Active Protection', 'data_type' => 'boolean', 'is_required' => true, 'railml_source' => 'protection.hasActiveProtection', 'display_order' => 3, 'show_in_list' => true],
            ['code' => 'protection_barriers', 'label_de' => 'Schrankensicherung', 'label_en' => 'Barrier Protection', 'data_type' => 'enum', 'railml_source' => 'protection.barriers', 'enum_options' => json_encode([
                ['value' => 'none', 'label_de' => 'Keine', 'label_en' => 'None'],
                ['value' => 'singleHalfBarrier', 'label_de' => 'Halbschranke einseitig', 'label_en' => 'Single Half Barrier'],
                ['value' => 'doubleHalfBarrier', 'label_de' => 'Halbschranke beidseitig', 'label_en' => 'Double Half Barrier'],
                ['value' => 'singleFullBarrier', 'label_de' => 'Vollschranke', 'label_en' => 'Full Barrier'],
            ]), 'display_order' => 4],
            ['code' => 'protection_lights', 'label_de' => 'Lichtsicherung', 'label_en' => 'Light Protection', 'data_type' => 'enum', 'railml_source' => 'protection.lights', 'enum_options' => json_encode([
                ['value' => 'none', 'label_de' => 'Keine', 'label_en' => 'None'],
                ['value' => 'flashing', 'label_de' => 'Blinklicht', 'label_en' => 'Flashing'],
                ['value' => 'continuous', 'label_de' => 'Dauerlicht', 'label_en' => 'Continuous'],
            ]), 'display_order' => 5],
            ['code' => 'activation', 'label_de' => 'Aktivierung', 'label_en' => 'Activation', 'data_type' => 'enum', 'railml_source' => 'LevelCrossingIS.activation', 'enum_options' => json_encode([
                ['value' => 'none', 'label_de' => 'Keine', 'label_en' => 'None'],
                ['value' => 'infrastructureAutomatic', 'label_de' => 'Automatisch (Infrastruktur)', 'label_en' => 'Infrastructure Automatic'],
                ['value' => 'infrastructureManual', 'label_de' => 'Manuell (Fahrdienstleiter)', 'label_en' => 'Infrastructure Manual'],
                ['value' => 'trainAutomatic', 'label_de' => 'Automatisch (Zug)', 'label_en' => 'Train Automatic'],
                ['value' => 'trainManual', 'label_de' => 'Manuell (Triebfahrzeugführer)', 'label_en' => 'Train Manual'],
            ]), 'display_order' => 6],
            ['code' => 'crossing_angle_deg', 'label_de' => 'Kreuzungswinkel (°)', 'label_en' => 'Crossing Angle (°)', 'data_type' => 'decimal', 'decimal_places' => 1, 'display_order' => 7],
            ['code' => 'sight_distance_left_m', 'label_de' => 'Sichtstrecke links (m)', 'label_en' => 'Sight Distance Left (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'group_name' => 'sight_fields', 'display_order' => 10],
            ['code' => 'sight_distance_right_m', 'label_de' => 'Sichtstrecke rechts (m)', 'label_en' => 'Sight Distance Right (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'group_name' => 'sight_fields', 'display_order' => 11],
        ];

        // Attributes for Speed Sign (Geschwindigkeitstafel) - element_type_id = 23
        $speedSignAttributes = [
            ['code' => 'speed_value_kmh', 'label_de' => 'Geschwindigkeit (km/h)', 'label_en' => 'Speed Value (km/h)', 'data_type' => 'integer', 'is_required' => true, 'railml_source' => 'SignalSpeed.maxSpeed', 'display_order' => 1, 'show_in_list' => true, 'show_in_map_popup' => true, 'show_in_vzg' => true],
            ['code' => 'is_signalized', 'label_de' => 'Beschildert', 'label_en' => 'Is Signalized', 'data_type' => 'boolean', 'default_value' => 'true', 'railml_source' => 'SpeedSection.isSignalized', 'display_order' => 2],
            ['code' => 'is_temporary', 'label_de' => 'Temporär', 'label_en' => 'Is Temporary', 'data_type' => 'boolean', 'default_value' => 'false', 'railml_source' => 'SpeedSection.isTemporary', 'display_order' => 3],
            ['code' => 'train_type', 'label_de' => 'Zugtyp', 'label_en' => 'Train Type', 'data_type' => 'enum', 'enum_options' => json_encode([
                ['value' => 'all', 'label_de' => 'Alle Züge', 'label_en' => 'All Trains'],
                ['value' => 'passenger', 'label_de' => 'Personenzüge', 'label_en' => 'Passenger Trains'],
                ['value' => 'freight', 'label_de' => 'Güterzüge', 'label_en' => 'Freight Trains'],
            ]), 'default_value' => 'all', 'display_order' => 4],
        ];

        // Attributes for Bridge (Brücke) - element_type_id = 30
        $bridgeAttributes = [
            ['code' => 'crossed_element_type', 'label_de' => 'Überquertes Element', 'label_en' => 'Crossed Element Type', 'data_type' => 'enum', 'railml_source' => 'crossedElement.type', 'enum_options' => json_encode([
                ['value' => 'river', 'label_de' => 'Fluss/Gewässer', 'label_en' => 'River'],
                ['value' => 'road', 'label_de' => 'Straße', 'label_en' => 'Road'],
                ['value' => 'railway', 'label_de' => 'Bahnstrecke', 'label_en' => 'Railway'],
                ['value' => 'valley', 'label_de' => 'Tal', 'label_en' => 'Valley'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'crossed_element_name', 'label_de' => 'Name des überquerten Elements', 'label_en' => 'Crossed Element Name', 'data_type' => 'string', 'railml_source' => 'crossedElement.name', 'display_order' => 2],
            ['code' => 'length_m', 'label_de' => 'Länge (m)', 'label_en' => 'Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'OverCrossing.length', 'display_order' => 3, 'show_in_list' => true],
            ['code' => 'clearance_height_m', 'label_de' => 'Lichte Höhe (m)', 'label_en' => 'Clearance Height (m)', 'data_type' => 'decimal', 'decimal_places' => 2, 'display_order' => 4],
            ['code' => 'max_speed_kmh', 'label_de' => 'Max. Geschwindigkeit (km/h)', 'label_en' => 'Max Speed (km/h)', 'data_type' => 'integer', 'display_order' => 5, 'show_in_vzg' => true],
            ['code' => 'weight_limit_t', 'label_de' => 'Gewichtsbeschränkung (t)', 'label_en' => 'Weight Limit (t)', 'data_type' => 'decimal', 'decimal_places' => 1, 'display_order' => 6],
            ['code' => 'construction_year', 'label_de' => 'Baujahr', 'label_en' => 'Construction Year', 'data_type' => 'integer', 'display_order' => 7],
            ['code' => 'last_inspection_date', 'label_de' => 'Letzte Hauptprüfung', 'label_en' => 'Last Inspection Date', 'data_type' => 'date', 'display_order' => 8],
        ];

        // Attributes for Tunnel - element_type_id = 31
        $tunnelAttributes = [
            ['code' => 'length_m', 'label_de' => 'Länge (m)', 'label_en' => 'Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'is_required' => true, 'display_order' => 1, 'show_in_list' => true, 'show_in_vzg' => true],
            ['code' => 'clearance_height_m', 'label_de' => 'Lichte Höhe (m)', 'label_en' => 'Clearance Height (m)', 'data_type' => 'decimal', 'decimal_places' => 2, 'display_order' => 2],
            ['code' => 'clearance_width_m', 'label_de' => 'Lichte Breite (m)', 'label_en' => 'Clearance Width (m)', 'data_type' => 'decimal', 'decimal_places' => 2, 'display_order' => 3],
            ['code' => 'max_speed_kmh', 'label_de' => 'Max. Geschwindigkeit (km/h)', 'label_en' => 'Max Speed (km/h)', 'data_type' => 'integer', 'display_order' => 4, 'show_in_vzg' => true],
            ['code' => 'has_emergency_exits', 'label_de' => 'Notausgänge vorhanden', 'label_en' => 'Has Emergency Exits', 'data_type' => 'boolean', 'display_order' => 5],
            ['code' => 'emergency_exit_count', 'label_de' => 'Anzahl Notausgänge', 'label_en' => 'Emergency Exit Count', 'data_type' => 'integer', 'display_order' => 6],
            ['code' => 'construction_year', 'label_de' => 'Baujahr', 'label_en' => 'Construction Year', 'data_type' => 'integer', 'display_order' => 7],
        ];

        // Attributes for Gradient Change (Neigungsänderung) - element_type_id = 40
        $gradientAttributes = [
            ['code' => 'gradient_start_permille', 'label_de' => 'Neigung Start (‰)', 'label_en' => 'Gradient Start (‰)', 'data_type' => 'decimal', 'decimal_places' => 1, 'is_required' => true, 'railml_source' => 'GradientCurve.startGradient', 'display_order' => 1, 'show_in_list' => true, 'show_in_vzg' => true],
            ['code' => 'gradient_end_permille', 'label_de' => 'Neigung Ende (‰)', 'label_en' => 'Gradient End (‰)', 'data_type' => 'decimal', 'decimal_places' => 1, 'is_required' => true, 'railml_source' => 'GradientCurve.endGradient', 'display_order' => 2, 'show_in_vzg' => true],
            ['code' => 'curve_type', 'label_de' => 'Kurventyp', 'label_en' => 'Curve Type', 'data_type' => 'enum', 'railml_source' => 'GradientCurve.gradientCurveType', 'enum_options' => json_encode([
                ['value' => 'straight', 'label_de' => 'Gerade', 'label_en' => 'Straight'],
                ['value' => 'arc', 'label_de' => 'Bogen', 'label_en' => 'Arc'],
                ['value' => 'mixed', 'label_de' => 'Gemischt', 'label_en' => 'Mixed'],
            ]), 'display_order' => 3],
            ['code' => 'radius_m', 'label_de' => 'Kuppen-/Wannenradius (m)', 'label_en' => 'Crest/Sag Radius (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'GradientCurve.radius', 'display_order' => 4],
        ];

        // Attributes for Operational Point (Betriebsstelle) - element_type_id = 10
        $opAttributes = [
            ['code' => 'op_code', 'label_de' => 'DS100-Code', 'label_en' => 'DS100 Code', 'data_type' => 'string', 'is_required' => true, 'railml_source' => 'designator', 'display_order' => 1, 'show_in_list' => true, 'show_in_map_popup' => true],
            ['code' => 'op_type', 'label_de' => 'Betriebsstellentyp', 'label_en' => 'Operational Point Type', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'opOperation.operationalType', 'enum_options' => json_encode([
                ['value' => 'station', 'label_de' => 'Bahnhof', 'label_en' => 'Station'],
                ['value' => 'halt', 'label_de' => 'Haltepunkt', 'label_en' => 'Halt'],
                ['value' => 'junction', 'label_de' => 'Abzweigstelle', 'label_en' => 'Junction'],
                ['value' => 'blockPost', 'label_de' => 'Blockstelle', 'label_en' => 'Block Post'],
                ['value' => 'depot', 'label_de' => 'Betriebswerk', 'label_en' => 'Depot'],
                ['value' => 'technicalStation', 'label_de' => 'Technische Station', 'label_en' => 'Technical Station'],
            ]), 'display_order' => 2, 'show_in_list' => true],
            ['code' => 'traffic_type', 'label_de' => 'Verkehrsart', 'label_en' => 'Traffic Type', 'data_type' => 'enum', 'railml_source' => 'opOperation.trafficType', 'enum_options' => json_encode([
                ['value' => 'passenger', 'label_de' => 'Personenverkehr', 'label_en' => 'Passenger'],
                ['value' => 'freight', 'label_de' => 'Güterverkehr', 'label_en' => 'Freight'],
                ['value' => 'mixed', 'label_de' => 'Gemischt', 'label_en' => 'Mixed'],
            ]), 'display_order' => 3],
        ];

        // Insert all attributes
        $attributeSets = [
            12 => $switchAttributes,       // Switch
            16 => $levelCrossingAttributes, // Level Crossing
            23 => $speedSignAttributes,    // Speed Sign
            30 => $bridgeAttributes,       // Bridge
            31 => $tunnelAttributes,       // Tunnel
            40 => $gradientAttributes,     // Gradient Change
            10 => $opAttributes,           // Operational Point
        ];

        foreach ($attributeSets as $elementTypeId => $attributes) {
            foreach ($attributes as $attr) {
                DB::table('inf_element_type_attributes')->insert([
                    'element_type_id' => $elementTypeId,
                    'attribute_code' => $attr['code'],
                    'label_de' => $attr['label_de'],
                    'label_en' => $attr['label_en'] ?? null,
                    'data_type' => $attr['data_type'],
                    'is_required' => $attr['is_required'] ?? false,
                    'is_system_attribute' => true,
                    'is_railml_attribute' => isset($attr['railml_source']),
                    'railml_source' => $attr['railml_source'] ?? null,
                    'default_value' => $attr['default_value'] ?? null,
                    'validation_rules' => null,
                    'enum_options' => $attr['enum_options'] ?? null,
                    'reference_element_type_id' => null,
                    'decimal_places' => $attr['decimal_places'] ?? null,
                    'display_order' => $attr['display_order'] ?? 0,
                    'show_in_list' => $attr['show_in_list'] ?? false,
                    'show_in_map_popup' => $attr['show_in_map_popup'] ?? false,
                    'show_in_vzg' => $attr['show_in_vzg'] ?? false,
                    'group_name' => $attr['group_name'] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('inf_element_type_attributes')->where('is_system_attribute', true)->delete();
    }
};
