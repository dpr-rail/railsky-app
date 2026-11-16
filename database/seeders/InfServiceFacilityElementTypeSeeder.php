<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the element types for service facilities (Serviceeinrichtungen) incl. their attributes.
 *
 * Group:  service_facilities
 * Types:  stabling_track (Abstellgleis), power_hydrant (Elektrant), water_stand (Wasserstand),
 *         disposal_facility (Entsorgungsanlage), fuel_station (Tankstelle), cleaning_area (Reinigungsplatz)
 *
 * Idempotent (keyed by code). Types are flagged `is_service_facility`; admins can additionally flag
 * any other type or single element. Must run after InfElementTypeSeeder.
 */
class InfServiceFacilityElementTypeSeeder extends Seeder
{
    public function run(): void
    {
        $groupId = $this->upsertType([
            'code' => 'service_facilities',
            'parent_id' => null,
            'name_de' => 'Serviceeinrichtungen',
            'name_en' => 'Service Facilities',
            'icon' => 'heroicon-o-wrench-screwdriver',
            'color' => '#F59E0B',
            'is_point_element' => true,
            'is_system_type' => true,
            'is_active' => true,
            'sort_order' => 6,
            'show_in_vzg' => false,
            'show_in_timetable' => false,
            'is_service_facility' => false,
        ]);

        $types = [
            ['stabling_track', 'Abstellgleis', 'Stabling Track', 'heroicon-o-arrows-right-left', 'stabling', false, 1,
                [
                    ['usable_length_m', 'Nutzbare Länge (m)', 'Usable Length (m)', 'decimal', 1, 1],
                    ['electrified', 'Elektrifiziert', 'Electrified', 'boolean', null, 2],
                    ['capacity_vehicles', 'Kapazität (Fahrzeuge)', 'Capacity (vehicles)', 'integer', null, 3],
                ]],
            ['power_hydrant', 'Elektrant', 'Power Hydrant', 'heroicon-o-bolt', 'power', true, 2,
                [
                    ['voltage_v', 'Spannung (V)', 'Voltage (V)', 'integer', null, 1],
                    ['connections', 'Anzahl Anschlüsse', 'Number of Connections', 'integer', null, 2],
                ]],
            ['water_stand', 'Wasserstand', 'Water Stand', 'heroicon-o-beaker', 'water', true, 3,
                [
                    ['taps', 'Anzahl Zapfstellen', 'Number of Taps', 'integer', null, 1],
                ]],
            ['disposal_facility', 'Entsorgungsanlage', 'Disposal Facility', 'heroicon-o-trash', 'disposal', true, 4, []],
            ['fuel_station', 'Tankstelle', 'Fuel Station', 'heroicon-o-fire', 'fuel', true, 5, []],
            ['cleaning_area', 'Reinigungsplatz', 'Cleaning Area', 'heroicon-o-sparkles', 'cleaning', true, 6, []],
        ];

        foreach ($types as [$code, $nameDe, $nameEn, $icon, $kind, $isPoint, $sort, $attributes]) {
            $typeId = $this->upsertType([
                'code' => $code,
                'parent_id' => $groupId,
                'name_de' => $nameDe,
                'name_en' => $nameEn,
                'icon' => $icon,
                'is_point_element' => $isPoint,
                'is_system_type' => true,
                'is_active' => true,
                'sort_order' => $sort,
                'show_in_vzg' => false,
                'show_in_timetable' => false,
                'is_service_facility' => true,
                'service_kind' => $kind,
            ]);

            foreach ($attributes as [$attrCode, $labelDe, $labelEn, $dataType, $decimals, $order]) {
                DB::table('inf_element_type_attributes')->updateOrInsert(
                    ['element_type_id' => $typeId, 'attribute_code' => $attrCode],
                    [
                        'label_de' => $labelDe,
                        'label_en' => $labelEn,
                        'data_type' => $dataType,
                        'is_required' => false,
                        'is_system_attribute' => true,
                        'is_railml_attribute' => false,
                        'decimal_places' => $decimals,
                        'display_order' => $order,
                        'show_in_list' => true,
                        'show_in_map_popup' => true,
                        'show_in_vzg' => false,
                        'updated_at' => now(),
                    ] + ['created_at' => now()]
                );
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function upsertType(array $data): int
    {
        $existing = DB::table('inf_element_types')->where('code', $data['code'])->first();

        if ($existing) {
            DB::table('inf_element_types')->where('id', $existing->id)->update($data + ['updated_at' => now()]);

            return (int) $existing->id;
        }

        return (int) DB::table('inf_element_types')->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
    }
}
