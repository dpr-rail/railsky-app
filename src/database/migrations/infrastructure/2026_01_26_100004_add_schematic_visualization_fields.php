<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds fields for schematic plan visualization to element types and elements.
     */
    public function up(): void
    {
        // ============================================================================
        // ELEMENT TYPES - Visualization Configuration
        // ============================================================================
        Schema::table('inf_element_types', function (Blueprint $table) {
            // Schematic plan visualization type
            $table->string('schematic_type', 20)->default('point')->after('show_in_timetable')
                ->comment('Darstellungstyp: point (Punkt), linear (Anfang/Ende/Füllung), area (Fläche)');

            // SVG symbols - stored as text (can be large SVG code)
            $table->text('symbol_map_svg')->nullable()->after('schematic_type')
                ->comment('SVG-Symbol für Kartenansicht');

            $table->text('schematic_point_svg')->nullable()->after('symbol_map_svg')
                ->comment('SVG-Symbol für Punktelemente im schematischen Plan');

            $table->text('schematic_start_svg')->nullable()->after('schematic_point_svg')
                ->comment('SVG-Symbol für Anfang linearer Elemente');

            $table->text('schematic_middle_svg')->nullable()->after('schematic_start_svg')
                ->comment('SVG-Muster für Mitte/Füllung linearer Elemente (wird wiederholt)');

            $table->text('schematic_end_svg')->nullable()->after('schematic_middle_svg')
                ->comment('SVG-Symbol für Ende linearer Elemente');

            // Value display configuration
            $table->string('schematic_value_attribute', 100)->nullable()->after('schematic_end_svg')
                ->comment('Attributcode dessen Wert im Symbol angezeigt wird (z.B. speed_value_kmh)');

            $table->string('schematic_value_position', 20)->nullable()->after('schematic_value_attribute')
                ->comment('Position des Wertes: above, below, inside, left, right');

            // Default positioning
            $table->string('schematic_default_side', 20)->default('right')->after('schematic_value_position')
                ->comment('Standard-Position zur Gleisachse: left, right, both, above, center');

            // Scale factor (1.0 = normal, 0.5 = half size, 2.0 = double size)
            $table->decimal('schematic_scale_factor', 4, 2)->default(1.00)->after('schematic_default_side')
                ->comment('Skalierungsfaktor relativ zur Basis-Symbolgröße');

            // Base dimensions in mm (for print/PDF output at defined scale)
            $table->decimal('schematic_base_width_mm', 6, 2)->nullable()->after('schematic_scale_factor')
                ->comment('Basis-Breite in mm bei Maßstab 1:1000');

            $table->decimal('schematic_base_height_mm', 6, 2)->nullable()->after('schematic_base_width_mm')
                ->comment('Basis-Höhe in mm bei Maßstab 1:1000');
        });

        // ============================================================================
        // ELEMENTS - Instance-specific position overrides for schematic view
        // ============================================================================
        Schema::table('inf_elements', function (Blueprint $table) {
            // Position offset from default (in mm at base scale)
            $table->decimal('schematic_offset_x', 8, 2)->default(0)->after('geo_longitude')
                ->comment('Horizontaler Versatz vom Standard in mm (positiv = rechts)');

            $table->decimal('schematic_offset_y', 8, 2)->default(0)->after('schematic_offset_x')
                ->comment('Vertikaler Versatz vom Standard in mm (positiv = oben)');

            // Override default side for this specific element
            $table->string('schematic_side_override', 20)->nullable()->after('schematic_offset_y')
                ->comment('Überschreibt Standard-Seite: left, right, both, above, center');

            // Custom rotation (degrees, clockwise)
            $table->decimal('schematic_rotation', 5, 1)->default(0)->after('schematic_side_override')
                ->comment('Drehwinkel in Grad (im Uhrzeigersinn)');

            // Custom scale override for this element (null = use type default)
            $table->decimal('schematic_scale_override', 4, 2)->nullable()->after('schematic_rotation')
                ->comment('Überschreibt Skalierungsfaktor des Typs');

            // Flag if element was manually positioned (vs. auto-positioned)
            $table->boolean('schematic_manually_positioned')->default(false)->after('schematic_scale_override')
                ->comment('True wenn manuell positioniert (nicht automatisch)');
        });

        // ============================================================================
        // Set default schematic types based on element type characteristics
        // ============================================================================

        // Point elements
        DB::table('inf_element_types')
            ->where('is_point_element', true)
            ->update(['schematic_type' => 'point']);

        // Linear elements
        DB::table('inf_element_types')
            ->where('is_point_element', false)
            ->update(['schematic_type' => 'linear']);

        // Set default sides based on element type
        // Signals typically on the right (driver's perspective in Germany)
        DB::table('inf_element_types')
            ->whereIn('code', ['main_signal', 'distant_signal', 'shunting_signal', 'speed_sign', 'whistle_board', 'milepost', 'other_signal'])
            ->update(['schematic_default_side' => 'right']);

        // Platforms can be left or right
        DB::table('inf_element_types')
            ->where('code', 'platform')
            ->update(['schematic_default_side' => 'both']);

        // Switches and crossings are on the track
        DB::table('inf_element_types')
            ->whereIn('code', ['switch', 'crossing', 'buffer_stop'])
            ->update(['schematic_default_side' => 'center']);

        // Track geometry elements (curves, gradients) are typically centered
        DB::table('inf_element_types')
            ->whereIn('code', ['gradient_change', 'curve_start', 'curve_end', 'transition_curve_start', 'transition_curve_end', 'vertical_curve_start', 'vertical_curve_end'])
            ->update(['schematic_default_side' => 'center']);

        // Level crossings span the track
        DB::table('inf_element_types')
            ->where('code', 'level_crossing')
            ->update(['schematic_default_side' => 'both']);

        // Set value attributes for relevant types
        DB::table('inf_element_types')
            ->where('code', 'speed_sign')
            ->update(['schematic_value_attribute' => 'speed_value_kmh', 'schematic_value_position' => 'inside']);

        DB::table('inf_element_types')
            ->where('code', 'milepost')
            ->update(['schematic_value_attribute' => 'kilometer_value', 'schematic_value_position' => 'below']);

        DB::table('inf_element_types')
            ->where('code', 'gradient_change')
            ->update(['schematic_value_attribute' => 'gradient_start_permille', 'schematic_value_position' => 'above']);

        DB::table('inf_element_types')
            ->whereIn('code', ['curve_start', 'transition_curve_start'])
            ->update(['schematic_value_attribute' => 'radius_m', 'schematic_value_position' => 'above']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inf_elements', function (Blueprint $table) {
            $table->dropColumn([
                'schematic_offset_x',
                'schematic_offset_y',
                'schematic_side_override',
                'schematic_rotation',
                'schematic_scale_override',
                'schematic_manually_positioned',
            ]);
        });

        Schema::table('inf_element_types', function (Blueprint $table) {
            $table->dropColumn([
                'schematic_type',
                'symbol_map_svg',
                'schematic_point_svg',
                'schematic_start_svg',
                'schematic_middle_svg',
                'schematic_end_svg',
                'schematic_value_attribute',
                'schematic_value_position',
                'schematic_default_side',
                'schematic_scale_factor',
                'schematic_base_width_mm',
                'schematic_base_height_mm',
            ]);
        });
    }
};
