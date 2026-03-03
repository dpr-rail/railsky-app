<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Add visibility fields for different map types:
     * - show_on_geographic: Visible on geographic (Leaflet) map
     * - show_on_schematic: Visible on schematic (Streckenband) map
     * - show_on_geometric: Visible on track geometry plan (Gleisgeometrischer Lageplan)
     */
    public function up(): void
    {
        Schema::table('inf_element_types', function (Blueprint $table) {
            $table->boolean('show_on_geographic')->default(true)->after('show_in_timetable')
                ->comment('Show on geographic (Leaflet) map');
            $table->boolean('show_on_schematic')->default(true)->after('show_on_geographic')
                ->comment('Show on schematic track band (Streckenband)');
            $table->boolean('show_on_geometric')->default(false)->after('show_on_schematic')
                ->comment('Show on track geometry plan (Gleisgeometrischer Lageplan)');

            // For geometric plan layer assignment
            $table->string('geometric_layer', 50)->nullable()->after('show_on_geometric')
                ->comment('Which geometric layer: gradient|curvature|cant|null');
        });

        // Set defaults based on element type characteristics
        // Elements with coordinates should show on geographic map
        // All elements show on schematic by default
        // Geometry-specific elements show on geometric plan

        // Mark geometry-related types for geometric plan display
        $geometryTypes = [
            // Gradient/Elevation related
            'gradient_change' => 'gradient',
            'gradient_post' => 'gradient',
            'summit' => 'gradient',
            'trough' => 'gradient',
            'vertical_curve' => 'gradient',

            // Curvature related
            'curve_start' => 'curvature',
            'curve_end' => 'curvature',
            'curve_change' => 'curvature',
            'transition_curve_start' => 'curvature',
            'transition_curve_end' => 'curvature',
            'clothoid_start' => 'curvature',
            'clothoid_end' => 'curvature',

            // Cant/Superelevation related
            'cant_start' => 'cant',
            'cant_end' => 'cant',
            'ramp_start' => 'cant',
            'ramp_end' => 'cant',
            'superelevation_start' => 'cant',
            'superelevation_end' => 'cant',
            'superelevation_change' => 'cant',
        ];

        foreach ($geometryTypes as $code => $layer) {
            DB::table('inf_element_types')
                ->where('code', $code)
                ->update([
                    'show_on_geometric' => true,
                    'geometric_layer' => $layer,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inf_element_types', function (Blueprint $table) {
            $table->dropColumn([
                'show_on_geographic',
                'show_on_schematic',
                'show_on_geometric',
                'geometric_layer',
            ]);
        });
    }
};
