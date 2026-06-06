<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds transition curve and vertical curve element types with their attributes.
     */
    public function up(): void
    {
        $now = now();

        // ============================================================================
        // NEW ELEMENT TYPES - Track Geometry (parent_id = 4)
        // ============================================================================
        $newElementTypes = [
            [
                'id' => 43,
                'parent_id' => 4,
                'code' => 'transition_curve_start',
                'name_de' => 'Übergangsbogeananfang',
                'name_en' => 'Transition Curve Start',
                'icon' => 'heroicon-o-arrow-long-right',
                'railml_type' => 'HorizontalCurve',
                'is_point_element' => true,
                'is_system_type' => true,
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'id' => 44,
                'parent_id' => 4,
                'code' => 'transition_curve_end',
                'name_de' => 'Übergangsbogende',
                'name_en' => 'Transition Curve End',
                'icon' => 'heroicon-o-arrow-long-left',
                'railml_type' => 'HorizontalCurve',
                'is_point_element' => true,
                'is_system_type' => true,
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'id' => 45,
                'parent_id' => 4,
                'code' => 'vertical_curve_start',
                'name_de' => 'Ausrundungsanfang',
                'name_en' => 'Vertical Curve Start',
                'icon' => 'heroicon-o-arrow-trending-up',
                'railml_type' => 'GradientCurve',
                'is_point_element' => true,
                'is_system_type' => true,
                'is_active' => true,
                'sort_order' => 6,
            ],
            [
                'id' => 46,
                'parent_id' => 4,
                'code' => 'vertical_curve_end',
                'name_de' => 'Ausrundungsende',
                'name_en' => 'Vertical Curve End',
                'icon' => 'heroicon-o-arrow-trending-down',
                'railml_type' => 'GradientCurve',
                'is_point_element' => true,
                'is_system_type' => true,
                'is_active' => true,
                'sort_order' => 7,
            ],
        ];

        foreach ($newElementTypes as $type) {
            DB::table('inf_element_types')->insert([
                'id' => $type['id'],
                'parent_id' => $type['parent_id'],
                'code' => $type['code'],
                'name_de' => $type['name_de'],
                'name_en' => $type['name_en'],
                'icon' => $type['icon'],
                'color' => null,
                'railml_type' => $type['railml_type'],
                'is_point_element' => $type['is_point_element'],
                'is_system_type' => $type['is_system_type'],
                'is_active' => $type['is_active'],
                'sort_order' => $type['sort_order'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Reset the sequence
        if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("SELECT setval('inf_element_types_id_seq', (SELECT MAX(id) FROM inf_element_types))");
        }

        // ============================================================================
        // ATTRIBUTES FOR TRANSITION CURVE START (Übergangsbogeananfang) - ID 43
        // ============================================================================
        $transitionCurveStartAttributes = [
            ['code' => 'transition_type', 'label_de' => 'Übergangsform', 'label_en' => 'Transition Type', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'HorizontalCurve.curveType', 'enum_options' => json_encode([
                ['value' => 'clothoid', 'label_de' => 'Klothoide', 'label_en' => 'Clothoid'],
                ['value' => 'cubicParabola', 'label_de' => 'Kubische Parabel', 'label_en' => 'Cubic Parabola'],
                ['value' => 'blossCurve', 'label_de' => 'Bloss-Kurve', 'label_en' => 'Bloss Curve'],
                ['value' => 'cosineCurve', 'label_de' => 'Kosinuskurve', 'label_en' => 'Cosine Curve'],
                ['value' => 'helmert', 'label_de' => 'Helmert-Kurve', 'label_en' => 'Helmert Curve'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'direction', 'label_de' => 'Bogenrichtung', 'label_en' => 'Curve Direction', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'HorizontalCurve.curveDirection', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Linksbogen', 'label_en' => 'Left Curve'],
                ['value' => 'right', 'label_de' => 'Rechtsbogen', 'label_en' => 'Right Curve'],
            ]), 'display_order' => 2, 'show_in_list' => true],
            ['code' => 'start_radius_m', 'label_de' => 'Anfangsradius (m)', 'label_en' => 'Start Radius (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'HorizontalCurve.startRadius', 'display_order' => 3, 'show_in_list' => true],
            ['code' => 'end_radius_m', 'label_de' => 'Endradius (m)', 'label_en' => 'End Radius (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'is_required' => true, 'railml_source' => 'HorizontalCurve.endRadius', 'display_order' => 4, 'show_in_list' => true],
            ['code' => 'length_m', 'label_de' => 'Übergangslänge (m)', 'label_en' => 'Transition Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'is_required' => true, 'railml_source' => 'HorizontalCurve.length', 'display_order' => 5, 'show_in_list' => true, 'show_in_vzg' => true],
            ['code' => 'parameter_a', 'label_de' => 'Klothoidenparameter A', 'label_en' => 'Clothoid Parameter A', 'data_type' => 'decimal', 'decimal_places' => 3, 'railml_source' => 'HorizontalCurve.clothoidConstant', 'display_order' => 6],
            ['code' => 'start_cant_mm', 'label_de' => 'Überhöhung Anfang (mm)', 'label_en' => 'Start Cant (mm)', 'data_type' => 'integer', 'railml_source' => 'HorizontalCurve.startCant', 'display_order' => 7],
            ['code' => 'end_cant_mm', 'label_de' => 'Überhöhung Ende (mm)', 'label_en' => 'End Cant (mm)', 'data_type' => 'integer', 'railml_source' => 'HorizontalCurve.endCant', 'display_order' => 8, 'show_in_vzg' => true],
            ['code' => 'cant_gradient_permille', 'label_de' => 'Überhöhungsrampe (‰)', 'label_en' => 'Cant Gradient (‰)', 'data_type' => 'decimal', 'decimal_places' => 2, 'railml_source' => 'HorizontalCurve.cantGradient', 'display_order' => 9],
            ['code' => 'azimuth_start_deg', 'label_de' => 'Azimut Anfang (°)', 'label_en' => 'Azimuth Start (°)', 'data_type' => 'decimal', 'decimal_places' => 4, 'railml_source' => 'HorizontalCurve.azimuthStart', 'display_order' => 10],
            ['code' => 'azimuth_end_deg', 'label_de' => 'Azimut Ende (°)', 'label_en' => 'Azimuth End (°)', 'data_type' => 'decimal', 'decimal_places' => 4, 'railml_source' => 'HorizontalCurve.azimuthEnd', 'display_order' => 11],
            ['code' => 'max_speed_kmh', 'label_de' => 'Max. Geschwindigkeit (km/h)', 'label_en' => 'Max Speed (km/h)', 'data_type' => 'integer', 'display_order' => 12, 'show_in_vzg' => true],
        ];

        // ============================================================================
        // ATTRIBUTES FOR TRANSITION CURVE END (Übergangsbogende) - ID 44
        // ============================================================================
        $transitionCurveEndAttributes = [
            ['code' => 'transition_type', 'label_de' => 'Übergangsform', 'label_en' => 'Transition Type', 'data_type' => 'enum', 'railml_source' => 'HorizontalCurve.curveType', 'enum_options' => json_encode([
                ['value' => 'clothoid', 'label_de' => 'Klothoide', 'label_en' => 'Clothoid'],
                ['value' => 'cubicParabola', 'label_de' => 'Kubische Parabel', 'label_en' => 'Cubic Parabola'],
                ['value' => 'blossCurve', 'label_de' => 'Bloss-Kurve', 'label_en' => 'Bloss Curve'],
                ['value' => 'cosineCurve', 'label_de' => 'Kosinuskurve', 'label_en' => 'Cosine Curve'],
                ['value' => 'helmert', 'label_de' => 'Helmert-Kurve', 'label_en' => 'Helmert Curve'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'direction', 'label_de' => 'Bogenrichtung', 'label_en' => 'Curve Direction', 'data_type' => 'enum', 'railml_source' => 'HorizontalCurve.curveDirection', 'enum_options' => json_encode([
                ['value' => 'left', 'label_de' => 'Linksbogen', 'label_en' => 'Left Curve'],
                ['value' => 'right', 'label_de' => 'Rechtsbogen', 'label_en' => 'Right Curve'],
            ]), 'display_order' => 2, 'show_in_list' => true],
            ['code' => 'start_radius_m', 'label_de' => 'Anfangsradius (m)', 'label_en' => 'Start Radius (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'is_required' => true, 'railml_source' => 'HorizontalCurve.startRadius', 'display_order' => 3, 'show_in_list' => true],
            ['code' => 'end_radius_m', 'label_de' => 'Endradius (m)', 'label_en' => 'End Radius (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'HorizontalCurve.endRadius', 'display_order' => 4, 'show_in_list' => true],
            ['code' => 'length_m', 'label_de' => 'Übergangslänge (m)', 'label_en' => 'Transition Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'HorizontalCurve.length', 'display_order' => 5, 'show_in_vzg' => true],
            ['code' => 'end_cant_mm', 'label_de' => 'Überhöhung Ende (mm)', 'label_en' => 'End Cant (mm)', 'data_type' => 'integer', 'railml_source' => 'HorizontalCurve.endCant', 'display_order' => 6],
            ['code' => 'azimuth_deg', 'label_de' => 'Azimut (°)', 'label_en' => 'Azimuth (°)', 'data_type' => 'decimal', 'decimal_places' => 4, 'railml_source' => 'HorizontalCurve.azimuth', 'display_order' => 7],
        ];

        // ============================================================================
        // ATTRIBUTES FOR VERTICAL CURVE START (Ausrundungsanfang) - ID 45
        // ============================================================================
        $verticalCurveStartAttributes = [
            ['code' => 'vertical_curve_type', 'label_de' => 'Ausrundungstyp', 'label_en' => 'Vertical Curve Type', 'data_type' => 'enum', 'is_required' => true, 'railml_source' => 'GradientCurve.type', 'enum_options' => json_encode([
                ['value' => 'crest', 'label_de' => 'Kuppe', 'label_en' => 'Crest'],
                ['value' => 'sag', 'label_de' => 'Wanne', 'label_en' => 'Sag'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'radius_m', 'label_de' => 'Ausrundungsradius (m)', 'label_en' => 'Vertical Curve Radius (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'is_required' => true, 'railml_source' => 'GradientCurve.radius', 'display_order' => 2, 'show_in_list' => true, 'show_in_vzg' => true],
            ['code' => 'gradient_before_permille', 'label_de' => 'Neigung vor Ausrundung (‰)', 'label_en' => 'Gradient Before (‰)', 'data_type' => 'decimal', 'decimal_places' => 2, 'is_required' => true, 'railml_source' => 'GradientCurve.startGradient', 'display_order' => 3, 'show_in_list' => true, 'show_in_vzg' => true],
            ['code' => 'gradient_after_permille', 'label_de' => 'Neigung nach Ausrundung (‰)', 'label_en' => 'Gradient After (‰)', 'data_type' => 'decimal', 'decimal_places' => 2, 'is_required' => true, 'railml_source' => 'GradientCurve.endGradient', 'display_order' => 4, 'show_in_list' => true, 'show_in_vzg' => true],
            ['code' => 'length_m', 'label_de' => 'Ausrundungslänge (m)', 'label_en' => 'Vertical Curve Length (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'GradientCurve.length', 'display_order' => 5, 'show_in_vzg' => true],
            ['code' => 'tangent_length_m', 'label_de' => 'Tangentenlänge (m)', 'label_en' => 'Tangent Length (m)', 'data_type' => 'decimal', 'decimal_places' => 2, 'railml_source' => 'GradientCurve.tangentLength', 'display_order' => 6],
            ['code' => 'direction_validity', 'label_de' => 'Wirkrichtung', 'label_en' => 'Direction Validity', 'data_type' => 'enum', 'railml_source' => 'GradientCurve.direction', 'enum_options' => json_encode([
                ['value' => 'normal', 'label_de' => 'Normal (aufsteigend)', 'label_en' => 'Normal (ascending)'],
                ['value' => 'reverse', 'label_de' => 'Gegen (absteigend)', 'label_en' => 'Reverse (descending)'],
            ]), 'display_order' => 7],
            ['code' => 'height_m', 'label_de' => 'Höhe über NN (m)', 'label_en' => 'Height Above Sea Level (m)', 'data_type' => 'decimal', 'decimal_places' => 2, 'railml_source' => 'GradientCurve.height', 'display_order' => 8],
            ['code' => 'max_speed_kmh', 'label_de' => 'Max. Geschwindigkeit (km/h)', 'label_en' => 'Max Speed (km/h)', 'data_type' => 'integer', 'display_order' => 9, 'show_in_vzg' => true],
        ];

        // ============================================================================
        // ATTRIBUTES FOR VERTICAL CURVE END (Ausrundungsende) - ID 46
        // ============================================================================
        $verticalCurveEndAttributes = [
            ['code' => 'vertical_curve_type', 'label_de' => 'Ausrundungstyp', 'label_en' => 'Vertical Curve Type', 'data_type' => 'enum', 'railml_source' => 'GradientCurve.type', 'enum_options' => json_encode([
                ['value' => 'crest', 'label_de' => 'Kuppe', 'label_en' => 'Crest'],
                ['value' => 'sag', 'label_de' => 'Wanne', 'label_en' => 'Sag'],
            ]), 'display_order' => 1, 'show_in_list' => true],
            ['code' => 'radius_m', 'label_de' => 'Ausrundungsradius (m)', 'label_en' => 'Vertical Curve Radius (m)', 'data_type' => 'decimal', 'decimal_places' => 1, 'railml_source' => 'GradientCurve.radius', 'display_order' => 2, 'show_in_list' => true],
            ['code' => 'gradient_end_permille', 'label_de' => 'Endneigung (‰)', 'label_en' => 'End Gradient (‰)', 'data_type' => 'decimal', 'decimal_places' => 2, 'railml_source' => 'GradientCurve.endGradient', 'display_order' => 3, 'show_in_vzg' => true],
            ['code' => 'height_m', 'label_de' => 'Höhe über NN (m)', 'label_en' => 'Height Above Sea Level (m)', 'data_type' => 'decimal', 'decimal_places' => 2, 'railml_source' => 'GradientCurve.height', 'display_order' => 4],
        ];

        // ============================================================================
        // INSERT ALL ATTRIBUTES
        // ============================================================================
        $attributeSets = [
            43 => $transitionCurveStartAttributes,
            44 => $transitionCurveEndAttributes,
            45 => $verticalCurveStartAttributes,
            46 => $verticalCurveEndAttributes,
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
        // Delete attributes for the new element types
        DB::table('inf_element_type_attributes')
            ->whereIn('element_type_id', [43, 44, 45, 46])
            ->delete();

        // Delete the element types
        DB::table('inf_element_types')
            ->whereIn('id', [43, 44, 45, 46])
            ->delete();
    }
};
