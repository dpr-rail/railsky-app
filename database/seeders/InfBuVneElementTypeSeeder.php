<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder für BÜ-spezifische InfElementTypes
 *
 * Neue Typen:
 *   - lf6_sign       Lf 6 – Beginn Geschwindigkeitsbeschränkung
 *   - lf7_sign       Lf 7 – Ende Geschwindigkeitsbeschränkung
 *   - lf7_bue_sign   Lf 7 + Zusatzschild BÜ (Höhersignalisierung)
 *   - warning_beacon Warnbake
 *   - andrew_cross   Andreaskreuz (Bild 201 StVO) – falls noch nicht vorhanden
 *
 * Hinweis: whistle_board (Bü 4 Pfeiftafel) hat ID 24 und existiert bereits.
 */
class InfBuVneElementTypeSeeder extends Seeder
{
    public function run(): void
    {
        // Finde parent type für Streckensignale (oder root)
        $signalParentId = DB::table('inf_element_types')
            ->whereIn('code', ['signal', 'trackside_equipment', 'railway_sign'])
            ->value('id');

        $types = [
            [
                'code' => 'lf6_sign',
                'name_de' => 'Lf 6 – Beginn Geschwindigkeitsbeschränkung',
                'name_en' => 'Lf 6 – Speed Restriction Start',
                'parent_id' => $signalParentId,
                'is_system' => true,
                'is_point_element' => true,
                'show_in_vzg' => true,
                'show_in_timetable' => false,
                // Lf-Signale führen nie einen eigenen, sprechenden Namen — nur einen technischen
                // Code. Weder Code noch Name sollen daher in VzG/Buchfahrplan gedruckt werden;
                // die Position wirkt sich weiterhin auf Geschwindigkeit/Bahnübergangs-Erkennung aus.
                'show_code' => false,
                'show_name' => false,
                'sort_order' => 310,
                'symbol_map_svg' => $this->getLf6Svg(),
            ],
            [
                'code' => 'lf7_sign',
                'name_de' => 'Lf 7 – Ende Geschwindigkeitsbeschränkung',
                'name_en' => 'Lf 7 – Speed Restriction End',
                'parent_id' => $signalParentId,
                'is_system' => true,
                'is_point_element' => true,
                'show_in_vzg' => true,
                'show_in_timetable' => false,
                'show_code' => false,
                'show_name' => false,
                'sort_order' => 311,
                'symbol_map_svg' => $this->getLf7Svg(),
            ],
            [
                'code' => 'lf7_bue_sign',
                'name_de' => 'Lf 7 + Zusatzschild BÜ (Höhersignalisierung)',
                'name_en' => 'Lf 7 + Level Crossing Supplement (Speed Raise)',
                'parent_id' => $signalParentId,
                'is_system' => true,
                'is_point_element' => true,
                'show_in_vzg' => true,
                'show_in_timetable' => false,
                'show_code' => false,
                'show_name' => false,
                'sort_order' => 312,
                'symbol_map_svg' => $this->getLf7BueSvg(),
            ],
            [
                'code' => 'warning_beacon',
                'name_de' => 'Warnbake (BÜ)',
                'name_en' => 'Warning Beacon (Level Crossing)',
                'parent_id' => $signalParentId,
                'is_system' => true,
                'is_point_element' => true,
                'show_in_vzg' => false,
                'show_in_timetable' => false,
                'sort_order' => 313,
                'symbol_map_svg' => $this->getWarningBeaconSvg(),
            ],
            [
                'code' => 'andrew_cross',
                'name_de' => 'Andreaskreuz (Bild 201 StVO)',
                'name_en' => 'Saint Andrew\'s Cross (StVO Sign 201)',
                'parent_id' => $signalParentId,
                'is_system' => true,
                'is_point_element' => true,
                'show_in_vzg' => false,
                'show_in_timetable' => false,
                'sort_order' => 314,
                'symbol_map_svg' => $this->getAndrewCrossSvg(),
            ],
        ];

        foreach ($types as $typeData) {
            $code = $typeData['code'];
            $nameDe = $typeData['name_de'];
            $nameEn = $typeData['name_en'];
            $svg = $typeData['symbol_map_svg'] ?? null;

            // Map to actual column names (is_system_type, name_de/name_en inline)
            unset($typeData['name_de'], $typeData['name_en'], $typeData['symbol_map_svg'], $typeData['is_system']);

            $dbData = array_merge($typeData, [
                'is_system_type' => true,
                'name_de' => $nameDe,
                'name_en' => $nameEn,
                'symbol_map_svg' => $svg,
            ]);

            $existing = DB::table('inf_element_types')->where('code', $code)->first();
            if ($existing) {
                DB::table('inf_element_types')
                    ->where('code', $code)
                    ->update(array_merge($dbData, ['updated_at' => now()]));
                $typeId = $existing->id;
            } else {
                $typeId = DB::table('inf_element_types')->insertGetId(
                    array_merge($dbData, ['created_at' => now(), 'updated_at' => now()])
                );
            }
        }

        $this->command->info('BÜ-spezifische InfElementTypes geseedet.');

        // ─── EAV-Attribute für BÜ-Signaltypen ────────────────────────────

        $directionEnumOptions = json_encode([
            ['value' => 'normal',  'label_de' => 'Normal (aufsteigend)',  'label_en' => 'Normal (ascending)'],
            ['value' => 'reverse', 'label_de' => 'Gegen (absteigend)',    'label_en' => 'Reverse (descending)'],
            ['value' => 'both',    'label_de' => 'Beide Richtungen',      'label_en' => 'Both Directions'],
        ]);

        // Typen, die direction_validity UND speed_kmh bekommen
        $speedAndDirectionCodes = ['lf6_sign', 'lf7_sign', 'lf7_bue_sign'];
        // Typen, die nur direction_validity bekommen
        $directionOnlyCodes = ['whistle_board'];

        $allSignalCodes = array_merge($speedAndDirectionCodes, $directionOnlyCodes);

        foreach ($allSignalCodes as $typeCode) {
            $typeId = DB::table('inf_element_types')->where('code', $typeCode)->value('id');
            if (! $typeId) {
                $this->command->warn("Element type '{$typeCode}' not found, skipping attribute setup.");

                continue;
            }

            // direction_validity (alle Signal-BÜ-Typen)
            $maxOrder = DB::table('inf_element_type_attributes')
                ->where('element_type_id', $typeId)
                ->max('display_order') ?? 0;

            DB::table('inf_element_type_attributes')->updateOrInsert(
                ['element_type_id' => $typeId, 'attribute_code' => 'direction_validity'],
                [
                    'label_de' => 'Wirkrichtung',
                    'label_en' => 'Direction Validity',
                    'data_type' => 'enum',
                    'is_required' => true,
                    'enum_options' => $directionEnumOptions,
                    'display_order' => $maxOrder + 1,
                    'show_in_list' => true,
                    'show_in_vzg' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            // speed_kmh + speed_valid_from (nur für Lf-Signale, nicht für Pfeiftafel)
            if (in_array($typeCode, $speedAndDirectionCodes)) {
                $maxOrder2 = DB::table('inf_element_type_attributes')
                    ->where('element_type_id', $typeId)
                    ->max('display_order') ?? 0;

                DB::table('inf_element_type_attributes')->updateOrInsert(
                    ['element_type_id' => $typeId, 'attribute_code' => 'speed_kmh'],
                    [
                        'label_de' => 'Geschwindigkeit (km/h)',
                        'label_en' => 'Speed (km/h)',
                        'data_type' => 'integer',
                        'is_required' => false,
                        'display_order' => $maxOrder2 + 1,
                        'show_in_list' => true,
                        'show_in_vzg' => true,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );

                $maxOrder3 = DB::table('inf_element_type_attributes')
                    ->where('element_type_id', $typeId)
                    ->max('display_order') ?? 0;

                // lf6_sign: Runtersignalisierung → ab Zugspitze
                // lf7_sign/lf7_bue_sign: Hochsignalisierung → ab Zugschluss
                $speedValidFromDefault = ($typeCode === 'lf6_sign') ? 'zugspitze' : 'zugschluss';

                DB::table('inf_element_type_attributes')->updateOrInsert(
                    ['element_type_id' => $typeId, 'attribute_code' => 'speed_valid_from'],
                    [
                        'label_de' => 'Gültig ab',
                        'label_en' => 'Valid From',
                        'data_type' => 'enum',
                        'is_required' => true,
                        'default_value' => $speedValidFromDefault,
                        'enum_options' => json_encode([
                            ['value' => 'zugspitze', 'label_de' => 'Zugspitze', 'label_en' => 'Front of Train'],
                            ['value' => 'zugschluss', 'label_de' => 'Zugschluss', 'label_en' => 'Rear of Train'],
                        ]),
                        'display_order' => $maxOrder3 + 1,
                        'show_in_list' => true,
                        'show_in_vzg' => true,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }

        $this->command->info('BÜ-Signal EAV-Attribute geseedet (direction_validity, speed_kmh).');
    }

    // ─── SVG-Symbole ─────────────────────────────────────────────────────

    private function getLf6Svg(): string
    {
        // Quadrat mit "Lf6" Text (gelbe Langsamfahrtstelle)
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" fill="#FFD700" stroke="#333" stroke-width="1.5"/><text x="12" y="16" text-anchor="middle" font-size="8" font-weight="bold" fill="#333">Lf6</text></svg>';
    }

    private function getLf7Svg(): string
    {
        // Quadrat mit "Lf7" Text (grüne Aufhebung)
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" fill="#90EE90" stroke="#333" stroke-width="1.5"/><text x="12" y="16" text-anchor="middle" font-size="8" font-weight="bold" fill="#333">Lf7</text></svg>';
    }

    private function getLf7BueSvg(): string
    {
        // Kombiniertes Symbol Lf7 + BÜ-Zusatz
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 28 24"><rect x="1" y="2" width="17" height="20" fill="#90EE90" stroke="#333" stroke-width="1.5"/><text x="10" y="16" text-anchor="middle" font-size="7" font-weight="bold" fill="#333">Lf7</text><rect x="19" y="7" width="8" height="10" fill="#fff" stroke="#333" stroke-width="1"/><text x="23" y="15" text-anchor="middle" font-size="5" fill="#333">BÜ</text></svg>';
    }

    private function getWarningBeaconSvg(): string
    {
        // Warnbake: diagonale Streifen
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><rect x="3" y="1" width="18" height="22" fill="white" stroke="#333" stroke-width="1.5"/><line x1="3" y1="8" x2="21" y2="8" stroke="#E00" stroke-width="3"/><line x1="3" y1="16" x2="21" y2="16" stroke="#E00" stroke-width="3"/></svg>';
    }

    private function getAndrewCrossSvg(): string
    {
        // Andreaskreuz (weißes X auf blauem Kreis)
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" fill="#1E3A8A"/><line x1="5" y1="5" x2="19" y2="19" stroke="white" stroke-width="3"/><line x1="19" y1="5" x2="5" y2="19" stroke="white" stroke-width="3"/></svg>';
    }
}
