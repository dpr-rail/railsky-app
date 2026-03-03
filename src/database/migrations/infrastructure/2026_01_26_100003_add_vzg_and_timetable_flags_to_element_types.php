<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds flags to element types to control visibility in VzG and timetable views.
     */
    public function up(): void
    {
        // Add new columns
        Schema::table('inf_element_types', function (Blueprint $table) {
            $table->boolean('show_in_vzg')->default(false)->after('is_active')
                ->comment('Ob dieser Elementtyp im Geschwindigkeitsverzeichnis (VzG) angezeigt werden soll');
            $table->boolean('show_in_timetable')->default(false)->after('show_in_vzg')
                ->comment('Ob dieser Elementtyp im Fahrplan angezeigt werden soll');
        });

        // Set appropriate defaults for existing element types
        // VzG-relevant types (speed restrictions, geometry, tunnels, bridges, etc.)
        $vzgTypes = [
            // Track Infrastructure
            10, // Betriebsstelle - yes for VzG (stops, stations)
            11, // Gleis - yes (track info)
            12, // Weiche - yes (speed restrictions on switches)
            16, // Bahnübergang - yes (speed restrictions, whistle)

            // Signaling
            23, // Geschwindigkeitstafel - definitely yes
            24, // Pfeiftafel - yes (related to level crossings)
            25, // Kilometertafel - yes (kilometer reference)

            // Civil Structures
            30, // Brücke - yes (speed/load restrictions)
            31, // Tunnel - yes (speed restrictions, length info)

            // Track Geometry - all relevant for VzG
            40, // Neigungsänderung
            41, // Bogenanfang
            42, // Bogenende
            43, // Übergangsbogeananfang
            44, // Übergangsbogende
            45, // Ausrundungsanfang
            46, // Ausrundungsende

            // Electrification
            50, // Fahrleitungsabschnitt - yes (system info)
            51, // Schutzstrecke - yes (speed restrictions)
            52, // Systemtrennstelle - yes (important for drivers)
        ];

        // Timetable-relevant types (operational points, platforms, signals affecting train runs)
        $timetableTypes = [
            // Track Infrastructure
            10, // Betriebsstelle - definitely yes (stops)
            15, // Bahnsteig - yes (platform info)
            16, // Bahnübergang - yes (affects train runs)

            // Signaling
            20, // Hauptsignal - yes (block sections)
            21, // Vorsignal - optionally
            23, // Geschwindigkeitstafel - yes (speed sections)
            25, // Kilometertafel - yes (reference points)

            // Civil Structures
            31, // Tunnel - yes (for long tunnels)

            // Electrification
            51, // Schutzstrecke - yes (affects train runs)
            52, // Systemtrennstelle - yes (affects multi-system trains)
        ];

        // Update VzG flags
        DB::table('inf_element_types')
            ->whereIn('id', $vzgTypes)
            ->update(['show_in_vzg' => true]);

        // Update timetable flags
        DB::table('inf_element_types')
            ->whereIn('id', $timetableTypes)
            ->update(['show_in_timetable' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inf_element_types', function (Blueprint $table) {
            $table->dropColumn(['show_in_vzg', 'show_in_timetable']);
        });
    }
};
