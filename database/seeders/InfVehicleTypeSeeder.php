<?php

namespace Database\Seeders;

use App\Models\InfVehicleType;
use Illuminate\Database\Seeder;

/**
 * Seeds representative vehicle types with physics parameters.
 * Data derived from OSRD examples and public UIC/manufacturer reference data.
 */
class InfVehicleTypeSeeder extends Seeder
{
    public function run(): void
    {
        $vehicles = [
            [
                'code' => 'VT_642',
                'name' => 'Siemens Desiro VT 642',
                'name_de' => 'Siemens Desiro VT 642',
                'manufacturer' => 'Siemens',
                'vehicle_category' => 'dmu',
                'mass_t' => 68.0,
                'rotating_mass_factor_percent' => 8.0,
                'max_speed_kmh' => 120,
                'power_kw' => 514,
                'davis_a' => 0.9500,
                'davis_b' => 0.013500,
                'davis_c' => 0.00031200,
                'service_brake_deceleration_mss' => 0.780,
                'emergency_brake_deceleration_mss' => 1.200,
                'traction_curve_data' => [
                    ['v_kmh' => 0,   'f_kn' => 90.0],
                    ['v_kmh' => 30,  'f_kn' => 90.0],
                    ['v_kmh' => 50,  'f_kn' => 73.5],
                    ['v_kmh' => 80,  'f_kn' => 43.2],
                    ['v_kmh' => 100, 'f_kn' => 30.5],
                    ['v_kmh' => 120, 'f_kn' => 22.0],
                ],
                'source' => 'OSRD/UIC reference data',
                'notes' => '2-car diesel multiple unit, common on German Nebenbahnen.',
            ],
            [
                'code' => 'VT_628',
                'name' => 'DB VT 628.4',
                'name_de' => 'DB VT 628.4',
                'manufacturer' => 'MAN / Duewag',
                'vehicle_category' => 'dmu',
                'mass_t' => 60.0,
                'rotating_mass_factor_percent' => 8.0,
                'max_speed_kmh' => 120,
                'power_kw' => 370,
                'davis_a' => 0.8200,
                'davis_b' => 0.011800,
                'davis_c' => 0.00027500,
                'service_brake_deceleration_mss' => 0.700,
                'emergency_brake_deceleration_mss' => 1.100,
                'traction_curve_data' => [
                    ['v_kmh' => 0,   'f_kn' => 74.0],
                    ['v_kmh' => 30,  'f_kn' => 74.0],
                    ['v_kmh' => 50,  'f_kn' => 55.0],
                    ['v_kmh' => 80,  'f_kn' => 31.0],
                    ['v_kmh' => 100, 'f_kn' => 21.5],
                    ['v_kmh' => 120, 'f_kn' => 16.0],
                ],
                'source' => 'OSRD/UIC reference data',
                'notes' => 'Classic DB diesel railcar, widely used on Nebenbahnen and branch lines.',
            ],
            [
                'code' => 'LINT_41',
                'name' => 'Alstom Coradia LINT 41',
                'name_de' => 'Alstom Coradia LINT 41',
                'manufacturer' => 'Alstom',
                'vehicle_category' => 'dmu',
                'mass_t' => 55.0,
                'rotating_mass_factor_percent' => 8.5,
                'max_speed_kmh' => 120,
                'power_kw' => 514,
                'davis_a' => 0.7500,
                'davis_b' => 0.011000,
                'davis_c' => 0.00024500,
                'service_brake_deceleration_mss' => 0.800,
                'emergency_brake_deceleration_mss' => 1.200,
                'traction_curve_data' => [
                    ['v_kmh' => 0,   'f_kn' => 85.0],
                    ['v_kmh' => 30,  'f_kn' => 85.0],
                    ['v_kmh' => 50,  'f_kn' => 62.0],
                    ['v_kmh' => 80,  'f_kn' => 38.5],
                    ['v_kmh' => 100, 'f_kn' => 28.0],
                    ['v_kmh' => 120, 'f_kn' => 22.5],
                ],
                'source' => 'OSRD/UIC reference data',
                'notes' => 'Modern lightweight DMU, used by many German regional operators.',
            ],
            [
                'code' => 'FLIRT_3',
                'name' => 'Stadler FLIRT 3 (3-teilig)',
                'name_de' => 'Stadler FLIRT 3 (3-teilig)',
                'manufacturer' => 'Stadler Rail',
                'vehicle_category' => 'emu',
                'mass_t' => 108.0,
                'rotating_mass_factor_percent' => 9.0,
                'max_speed_kmh' => 160,
                'power_kw' => 2600,
                'davis_a' => 1.2000,
                'davis_b' => 0.016000,
                'davis_c' => 0.00038500,
                'service_brake_deceleration_mss' => 0.850,
                'emergency_brake_deceleration_mss' => 1.300,
                'traction_curve_data' => [
                    ['v_kmh' => 0,   'f_kn' => 180.0],
                    ['v_kmh' => 40,  'f_kn' => 180.0],
                    ['v_kmh' => 80,  'f_kn' => 117.0],
                    ['v_kmh' => 100, 'f_kn' => 90.0],
                    ['v_kmh' => 130, 'f_kn' => 62.0],
                    ['v_kmh' => 160, 'f_kn' => 48.0],
                ],
                'source' => 'OSRD/UIC reference data',
                'notes' => '3-car electric multiple unit, widely used in European regional rail.',
            ],
            [
                'code' => 'BR_218',
                'name' => 'DB BR 218',
                'name_de' => 'DB BR 218 (Diesellokomotive)',
                'manufacturer' => 'Krupp / MaK',
                'vehicle_category' => 'loco_diesel',
                'mass_t' => 80.0,
                'rotating_mass_factor_percent' => 10.0,
                'max_speed_kmh' => 140,
                'power_kw' => 1985,
                'davis_a' => 1.8500,
                'davis_b' => 0.022000,
                'davis_c' => 0.00018500,
                'service_brake_deceleration_mss' => 0.600,
                'emergency_brake_deceleration_mss' => 0.900,
                'traction_curve_data' => [
                    ['v_kmh' => 0,   'f_kn' => 240.0],
                    ['v_kmh' => 20,  'f_kn' => 240.0],
                    ['v_kmh' => 50,  'f_kn' => 143.0],
                    ['v_kmh' => 80,  'f_kn' => 89.0],
                    ['v_kmh' => 100, 'f_kn' => 71.0],
                    ['v_kmh' => 120, 'f_kn' => 56.0],
                    ['v_kmh' => 140, 'f_kn' => 44.0],
                ],
                'source' => 'OSRD/UIC reference data',
                'notes' => 'Classic DB diesel locomotive for mixed passenger and freight service.',
            ],
            [
                'code' => 'BR_185',
                'name' => 'Bombardier TRAXX AC2 (BR 185)',
                'name_de' => 'Bombardier TRAXX AC2 (BR 185, Elektrolokomotive)',
                'manufacturer' => 'Bombardier (now Alstom)',
                'vehicle_category' => 'loco_electric',
                'mass_t' => 87.0,
                'rotating_mass_factor_percent' => 10.0,
                'max_speed_kmh' => 140,
                'power_kw' => 5600,
                'davis_a' => 1.9500,
                'davis_b' => 0.024000,
                'davis_c' => 0.00016500,
                'service_brake_deceleration_mss' => 0.650,
                'emergency_brake_deceleration_mss' => 1.000,
                'traction_curve_data' => [
                    ['v_kmh' => 0,   'f_kn' => 300.0],
                    ['v_kmh' => 40,  'f_kn' => 300.0],
                    ['v_kmh' => 80,  'f_kn' => 252.0],
                    ['v_kmh' => 100, 'f_kn' => 201.6],
                    ['v_kmh' => 120, 'f_kn' => 168.0],
                    ['v_kmh' => 140, 'f_kn' => 144.0],
                ],
                'source' => 'OSRD/UIC reference data',
                'notes' => 'High-power electric locomotive for passenger and freight. TRAXX AC2 platform.',
            ],
            [
                'code' => 'GUETER_800T',
                'name' => 'Güterzug typisch 800 t',
                'name_de' => 'Güterzug typisch 800 t',
                'manufacturer' => null,
                'vehicle_category' => 'freight',
                'mass_t' => 800.0,
                'rotating_mass_factor_percent' => 6.0,
                'max_speed_kmh' => 100,
                'power_kw' => null,
                'davis_a' => 8.0000,
                'davis_b' => 0.095000,
                'davis_c' => 0.00085000,
                'service_brake_deceleration_mss' => 0.450,
                'emergency_brake_deceleration_mss' => 0.700,
                'traction_curve_data' => null,
                'source' => 'OSRD/UIC reference data',
                'notes' => 'Representative 800t freight train. Traction curve depends on locomotive; use BR_185 as reference loco.',
            ],
        ];

        foreach ($vehicles as $data) {
            InfVehicleType::updateOrCreate(
                ['code' => $data['code']],
                $data
            );
        }

        $this->command->info('InfVehicleTypeSeeder: '.count($vehicles).' vehicle types seeded.');
    }
}
