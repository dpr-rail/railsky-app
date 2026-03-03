<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the global ZLB command reason list per Ril 436.
 * All records have tenant_id = null (global defaults).
 */
class ZlbCommandReasonSeeder extends Seeder
{
    public function run(): void
    {
        $reasons = [
            // Gleisbelegung, Zugfolge
            ['reason_number' => '1',  'reason_text' => 'Gleis kann besetzt sein', 'speed_type' => 'auf_sicht', 'speed_kmh' => null, 'sort_order' => 10],
            ['reason_number' => '2',  'reason_text' => 'Fahrzeuge im Gleis', 'speed_type' => 'auf_sicht', 'speed_kmh' => null, 'sort_order' => 20],
            ['reason_number' => '3',  'reason_text' => 'Mehrere Sperrfahrten unterwegs', 'speed_type' => 'auf_sicht', 'speed_kmh' => null, 'sort_order' => 30],
            ['reason_number' => '4',  'reason_text' => 'Einfahrt in ein Stumpfgleis', 'speed_type' => 'fixed_km', 'speed_kmh' => 30, 'sort_order' => 40],
            ['reason_number' => '5',  'reason_text' => 'Einfahrt in ein teilweise besetztes Gleis oder nur teilweise befahrbares Gleis', 'speed_type' => 'fixed_km', 'speed_kmh' => 20, 'sort_order' => 50],
            ['reason_number' => '6',  'reason_text' => 'Durchrutschweg besetzt, nur teilweise befahrbar oder nicht ausreichend', 'speed_type' => 'fixed_km', 'speed_kmh' => 30, 'sort_order' => 60],
            ['reason_number' => '7',  'reason_text' => 'Verständigung zwischen Zuglaufstellen gestört', 'speed_type' => 'auf_sicht', 'speed_kmh' => null, 'sort_order' => 70],
            ['reason_number' => '8',  'reason_text' => 'Auf der Strecke ruht die Arbeit', 'speed_type' => 'fixed_km', 'speed_kmh' => 50, 'sort_order' => 80],
            // Bahnübergänge, Übergänge zu Bahnsteigen
            ['reason_number' => '10', 'reason_text' => 'Bahnübergänge nicht ausreichend gesichert', 'speed_type' => 'fixed_km', 'speed_kmh' => 20, 'sort_order' => 100],
            ['reason_number' => '11', 'reason_text' => 'Spurrillen nicht von Eis und Schnee gereinigt', 'speed_type' => 'fixed_km', 'speed_kmh' => 30, 'sort_order' => 110],
            ['reason_number' => '12', 'reason_text' => 'Höhengleiche Übergänge zu Bahnsteigen nicht gesichert', 'speed_type' => 'auf_sicht', 'speed_kmh' => null, 'sort_order' => 120],
            // Arbeiten, La
            ['reason_number' => '20', 'reason_text' => 'Bauarbeiten', 'speed_type' => 'variable', 'speed_kmh' => null, 'sort_order' => 200],
            ['reason_number' => '21', 'reason_text' => 'Unbefahrbare Stelle im gesperrten Gleis', 'speed_type' => 'auf_sicht', 'speed_kmh' => null, 'sort_order' => 210],
            ['reason_number' => '22', 'reason_text' => 'Zustand nach Bauarbeiten', 'speed_type' => 'variable', 'speed_kmh' => null, 'sort_order' => 220],
            ['reason_number' => '23', 'reason_text' => 'Arbeitsstelle nicht benachrichtigt', 'speed_type' => 'auf_sicht', 'speed_kmh' => null, 'sort_order' => 230],
            ['reason_number' => '24', 'reason_text' => 'Niedrigere Geschwindigkeit gegenüber der La', 'speed_type' => 'variable', 'speed_kmh' => null, 'sort_order' => 240],
            // Mängel an Bahnanlagen
            ['reason_number' => '30', 'reason_text' => 'Mängel am Oberbau', 'speed_type' => 'variable', 'speed_kmh' => null, 'sort_order' => 300],
            ['reason_number' => '31', 'reason_text' => 'Verdacht auf Oberleitungsschäden (auch im Nachbargleis)', 'speed_type' => 'auf_sicht', 'speed_kmh' => null, 'sort_order' => 310],
            ['reason_number' => '32', 'reason_text' => 'Verdacht auf Unwetterschäden (Erdrutsch, Sturmschäden, usw.)', 'speed_type' => 'auf_sicht', 'speed_kmh' => null, 'sort_order' => 320],
            ['reason_number' => '33', 'reason_text' => 'Verdacht auf Eiszapfenbildung im Tunnel', 'speed_type' => 'auf_sicht', 'speed_kmh' => null, 'sort_order' => 330],
            ['reason_number' => '35', 'reason_text' => 'Weichen außer Abhängigkeit von Signalen', 'speed_type' => 'fixed_km', 'speed_kmh' => 50, 'sort_order' => 350],
            // Besonderheiten am Zug
            ['reason_number' => '40', 'reason_text' => 'Engstelle für Lü-Sendungen', 'speed_type' => 'fixed_km', 'speed_kmh' => 10, 'sort_order' => 400],
            ['reason_number' => '41', 'reason_text' => 'Eingeschränkte Tragfähigkeit der Bahnanlagen für Schwerwagen', 'speed_type' => 'variable', 'speed_kmh' => null, 'sort_order' => 410],
            ['reason_number' => '42', 'reason_text' => 'Spitzensignal unvollständig', 'speed_type' => 'fixed_km', 'speed_kmh' => 40, 'sort_order' => 420],
        ];

        $now = now();
        foreach ($reasons as &$reason) {
            $reason['tenant_id'] = null;
            $reason['is_active'] = true;
            $reason['created_at'] = $now;
            $reason['updated_at'] = $now;
        }

        // Skip if already seeded (global records already exist)
        if (DB::table('zlb_command_reasons')->whereNull('tenant_id')->exists()) {
            return;
        }

        DB::table('zlb_command_reasons')->insert($reasons);
    }
}
