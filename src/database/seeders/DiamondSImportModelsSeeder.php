<?php

namespace Database\Seeders;

use App\Models\InfGlmImportModel;
use App\Models\InfGlmSensor;
use App\Models\InfGlmSensorThreshold;
use Illuminate\Database\Seeder;

/**
 * Seeder for Diamond-S / SGMT-5 GLM import model configurations.
 *
 * Creates two pre-configured import models for Diamond-S measuring coaches:
 *  1. Without GPS  – ITB-KM3,090-4,000 style (tab-separated, ISO-8859-1, 60 header rows)
 *  2. With GPS     – NNE MP61B style        (tab-separated, ISO-8859-1, 62 header rows, combined GPS column)
 *
 * Module: Infrastructure — Feature: inf_track_geometry
 */
class DiamondSImportModelsSeeder extends Seeder
{
    public function run(): void
    {
        // ========================================================
        // Modell 1: Diamond-S / SGMT-5 ohne GPS
        // ========================================================
        $model1 = InfGlmImportModel::firstOrCreate(
            ['name' => 'Diamond-S / SGMT-5 ohne GPS'],
            [
                'description' => 'Diamond-S / SGMT-5 Messdatei ohne GPS-Daten. Trennzeichen: Tab, Encoding: ISO-8859-1, 60 Header-Zeilen. Distanz in Meter (Spalte 0).',
                'separator' => '\t',
                'decimal_separator' => ',',
                'header_rows_skip' => 60,
                'distance_column_index' => 0,
                'distance_unit' => 'm',
                'gps_lat_column_index' => null,
                'gps_lng_column_index' => null,
                'gps_combined_column_index' => null,
                'gps_format' => 'decimal',
                'file_encoding' => 'ISO-8859-1',
                'ereignis_column_index' => 10,
                'kommentar_column_index' => 11,
                'status_column_index' => 12,
                'is_active' => true,
            ]
        );

        $this->createSensorsModel1($model1);

        $this->command->info('✅ Diamond-S / SGMT-5 ohne GPS: Import-Modell angelegt.');

        // ========================================================
        // Modell 2: Diamond-S mit GPS
        // ========================================================
        $model2 = InfGlmImportModel::firstOrCreate(
            ['name' => 'Diamond-S mit GPS'],
            [
                'description' => 'Diamond-S Messdatei mit kombinierter GPS-Spalte (N{lat}:E{lng}). Trennzeichen: Tab, Encoding: ISO-8859-1, 62 Header-Zeilen. GPS in Spalte 0, Distanz in Spalte 1.',
                'separator' => '\t',
                'decimal_separator' => ',',
                'header_rows_skip' => 62,
                'distance_column_index' => 1,
                'distance_unit' => 'm',
                'gps_lat_column_index' => null,
                'gps_lng_column_index' => null,
                'gps_combined_column_index' => 0,
                'gps_format' => 'ddmm',
                'file_encoding' => 'ISO-8859-1',
                'ereignis_column_index' => 11,
                'kommentar_column_index' => 12,
                'status_column_index' => 13,
                'is_active' => true,
            ]
        );

        $this->createSensorsModel2($model2);

        $this->command->info('✅ Diamond-S mit GPS: Import-Modell angelegt.');
    }

    // -----------------------------------------------------------------------
    // Sensoren & Schwellenwerte – Modell 1 (ohne GPS)
    // Toleranzwerte: T1 == T2 → nur 2 Bänder (ok / critical)
    // -----------------------------------------------------------------------
    private function createSensorsModel1(InfGlmImportModel $model): void
    {
        $sensors = [
            [
                'code' => 'gauge', 'name' => 'Spurweite', 'unit' => 'mm',
                'column_index' => 1, 'sort_order' => 1,
                // Soll 1435 | T1/T2 min 1430 max 1470 (T1==T2)
                'thresholds' => [
                    ['label' => 'OK',       'severity' => 'ok',       'color' => '#10B981', 'min' => 1430.0, 'max' => 1470.0, 'sort' => 1],
                    ['label' => 'Zu klein', 'severity' => 'critical', 'color' => '#EF4444', 'min' => null,   'max' => 1430.0, 'sort' => 2],
                    ['label' => 'Zu groß',  'severity' => 'critical', 'color' => '#EF4444', 'min' => 1470.0, 'max' => null,   'sort' => 3],
                ],
            ],
            [
                'code' => 'groove_l', 'name' => 'Rille links', 'unit' => 'mm',
                'column_index' => 2, 'sort_order' => 2,
                // T1/T2 min 34 max 142 (T1==T2)
                'thresholds' => [
                    ['label' => 'OK',      'severity' => 'ok',       'color' => '#10B981', 'min' => 34.0,  'max' => 142.0, 'sort' => 1],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => null,  'max' => 34.0,  'sort' => 2],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => 142.0, 'max' => null,  'sort' => 3],
                ],
            ],
            [
                'code' => 'groove_r', 'name' => 'Rille rechts', 'unit' => 'mm',
                'column_index' => 3, 'sort_order' => 3,
                'thresholds' => [
                    ['label' => 'OK',      'severity' => 'ok',       'color' => '#10B981', 'min' => 34.0,  'max' => 142.0, 'sort' => 1],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => null,  'max' => 34.0,  'sort' => 2],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => 142.0, 'max' => null,  'sort' => 3],
                ],
            ],
            [
                'code' => 'guide_surface', 'name' => 'Leitfläche', 'unit' => 'mm',
                'column_index' => 4, 'sort_order' => 4,
                // T1/T2 min 1200 max 1400 (T1 min 1339 max 1350, T2 min 1200 max 1400)
                'thresholds' => [
                    ['label' => 'OK',       'severity' => 'ok',       'color' => '#10B981', 'min' => 1339.0, 'max' => 1350.0, 'sort' => 1],
                    ['label' => 'Warnung',  'severity' => 'warning',  'color' => '#F59E0B', 'min' => 1200.0, 'max' => 1339.0, 'sort' => 2],
                    ['label' => 'Warnung',  'severity' => 'warning',  'color' => '#F59E0B', 'min' => 1350.0, 'max' => 1400.0, 'sort' => 3],
                    ['label' => 'Krit.',    'severity' => 'critical', 'color' => '#EF4444', 'min' => null,   'max' => 1200.0, 'sort' => 4],
                    ['label' => 'Krit.',    'severity' => 'critical', 'color' => '#EF4444', 'min' => 1400.0, 'max' => null,   'sort' => 5],
                ],
            ],
            [
                'code' => 'ls_rrl', 'name' => 'LS zu RRL', 'unit' => 'mm',
                'column_index' => 5, 'sort_order' => 5,
                // T1 min 1389 max 1397 | T2 min 1220 max 1400
                'thresholds' => [
                    ['label' => 'OK',      'severity' => 'ok',       'color' => '#10B981', 'min' => 1389.0, 'max' => 1397.0, 'sort' => 1],
                    ['label' => 'Warnung', 'severity' => 'warning',  'color' => '#F59E0B', 'min' => 1220.0, 'max' => 1389.0, 'sort' => 2],
                    ['label' => 'Warnung', 'severity' => 'warning',  'color' => '#F59E0B', 'min' => 1397.0, 'max' => 1400.0, 'sort' => 3],
                    ['label' => 'Krit.',   'severity' => 'critical', 'color' => '#EF4444', 'min' => null,   'max' => 1220.0, 'sort' => 4],
                    ['label' => 'Krit.',   'severity' => 'critical', 'color' => '#EF4444', 'min' => 1400.0, 'max' => null,   'sort' => 5],
                ],
            ],
            [
                'code' => 'rs_lrl', 'name' => 'RS zu LRL', 'unit' => 'mm',
                'column_index' => 6, 'sort_order' => 6,
                // T1 min 1389 max 1397 | T2 min 1200 max 1400
                'thresholds' => [
                    ['label' => 'OK',      'severity' => 'ok',       'color' => '#10B981', 'min' => 1389.0, 'max' => 1397.0, 'sort' => 1],
                    ['label' => 'Warnung', 'severity' => 'warning',  'color' => '#F59E0B', 'min' => 1200.0, 'max' => 1389.0, 'sort' => 2],
                    ['label' => 'Warnung', 'severity' => 'warning',  'color' => '#F59E0B', 'min' => 1397.0, 'max' => 1400.0, 'sort' => 3],
                    ['label' => 'Krit.',   'severity' => 'critical', 'color' => '#EF4444', 'min' => null,   'max' => 1200.0, 'sort' => 4],
                    ['label' => 'Krit.',   'severity' => 'critical', 'color' => '#EF4444', 'min' => 1400.0, 'max' => null,   'sort' => 5],
                ],
            ],
            [
                'code' => 'cant', 'name' => 'Querneigung', 'unit' => 'mm',
                'column_index' => 7, 'sort_order' => 7,
                // T1/T2 min -160 max 160 (T1==T2 → nur ok/critical)
                'thresholds' => [
                    ['label' => 'OK',      'severity' => 'ok',       'color' => '#10B981', 'min' => -160.0, 'max' => 160.0, 'sort' => 1],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => null,   'max' => -160.0, 'sort' => 2],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => 160.0,  'max' => null,  'sort' => 3],
                ],
            ],
            [
                'code' => 'warp_1m', 'name' => 'Verwindung 1m', 'unit' => 'mm',
                'column_index' => 8, 'sort_order' => 8,
                // T1 max 20 | T2 max 22
                'thresholds' => [
                    ['label' => 'OK',      'severity' => 'ok',       'color' => '#10B981', 'min' => 0.0,  'max' => 20.0, 'sort' => 1],
                    ['label' => 'Warnung', 'severity' => 'warning',  'color' => '#F59E0B', 'min' => 20.0, 'max' => 22.0, 'sort' => 2],
                    ['label' => 'Krit.',   'severity' => 'critical', 'color' => '#EF4444', 'min' => 22.0, 'max' => null, 'sort' => 3],
                ],
            ],
            [
                'code' => 'warp_3m', 'name' => 'Verwindung 3m', 'unit' => 'mm',
                'column_index' => 9, 'sort_order' => 9,
                // T1 max 20 | T2 max 22
                'thresholds' => [
                    ['label' => 'OK',      'severity' => 'ok',       'color' => '#10B981', 'min' => 0.0,  'max' => 20.0, 'sort' => 1],
                    ['label' => 'Warnung', 'severity' => 'warning',  'color' => '#F59E0B', 'min' => 20.0, 'max' => 22.0, 'sort' => 2],
                    ['label' => 'Krit.',   'severity' => 'critical', 'color' => '#EF4444', 'min' => 22.0, 'max' => null, 'sort' => 3],
                ],
            ],
        ];

        $this->createSensorsAndThresholds($model, $sensors);
    }

    // -----------------------------------------------------------------------
    // Sensoren & Schwellenwerte – Modell 2 (mit GPS, alle Indizes +1)
    // Toleranzwerte: T1 ≠ T2 → 3 Bänder (ok / warning / critical)
    // -----------------------------------------------------------------------
    private function createSensorsModel2(InfGlmImportModel $model): void
    {
        $sensors = [
            [
                'code' => 'gauge', 'name' => 'Spurweite', 'unit' => 'mm',
                'column_index' => 2, 'sort_order' => 1,
                // T1 min 1431 max 1460 | T2 min 1430 max 1465
                'thresholds' => [
                    ['label' => 'OK',       'severity' => 'ok',       'color' => '#10B981', 'min' => 1431.0, 'max' => 1460.0, 'sort' => 1],
                    ['label' => 'Warnung',  'severity' => 'warning',  'color' => '#F59E0B', 'min' => 1430.0, 'max' => 1431.0, 'sort' => 2],
                    ['label' => 'Warnung',  'severity' => 'warning',  'color' => '#F59E0B', 'min' => 1460.0, 'max' => 1465.0, 'sort' => 3],
                    ['label' => 'Krit.',    'severity' => 'critical', 'color' => '#EF4444', 'min' => null,   'max' => 1430.0, 'sort' => 4],
                    ['label' => 'Krit.',    'severity' => 'critical', 'color' => '#EF4444', 'min' => 1465.0, 'max' => null,   'sort' => 5],
                ],
            ],
            [
                'code' => 'groove_l', 'name' => 'Rille links', 'unit' => 'mm',
                'column_index' => 3, 'sort_order' => 2,
                // T1/T2 min 41 max 49 (T1==T2)
                'thresholds' => [
                    ['label' => 'OK',      'severity' => 'ok',       'color' => '#10B981', 'min' => 41.0, 'max' => 49.0, 'sort' => 1],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => null, 'max' => 41.0, 'sort' => 2],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => 49.0, 'max' => null, 'sort' => 3],
                ],
            ],
            [
                'code' => 'groove_r', 'name' => 'Rille rechts', 'unit' => 'mm',
                'column_index' => 4, 'sort_order' => 3,
                'thresholds' => [
                    ['label' => 'OK',      'severity' => 'ok',       'color' => '#10B981', 'min' => 41.0, 'max' => 49.0, 'sort' => 1],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => null, 'max' => 41.0, 'sort' => 2],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => 49.0, 'max' => null, 'sort' => 3],
                ],
            ],
            [
                'code' => 'guide_surface', 'name' => 'Leitfläche', 'unit' => 'mm',
                'column_index' => 5, 'sort_order' => 4,
                // T1/T2 1500 = 1500 (alles außerhalb = critical, nichts = warning)
                'thresholds' => [
                    ['label' => 'OK',    'severity' => 'ok',       'color' => '#10B981', 'min' => 1500.0, 'max' => 1500.0, 'sort' => 1],
                    ['label' => 'Krit.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => null,   'max' => 1500.0, 'sort' => 2],
                    ['label' => 'Krit.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => 1500.0, 'max' => null,   'sort' => 3],
                ],
            ],
            [
                'code' => 'ls_rrl', 'name' => 'LS zu RRL', 'unit' => 'mm',
                'column_index' => 6, 'sort_order' => 5,
                // T1 min 1383 max 1391 | T2 min 1383 max 1391 (T1==T2)
                'thresholds' => [
                    ['label' => 'OK',      'severity' => 'ok',       'color' => '#10B981', 'min' => 1383.0, 'max' => 1391.0, 'sort' => 1],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => null,   'max' => 1383.0, 'sort' => 2],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => 1391.0, 'max' => null,   'sort' => 3],
                ],
            ],
            [
                'code' => 'rs_lrl', 'name' => 'RS zu LRL', 'unit' => 'mm',
                'column_index' => 7, 'sort_order' => 6,
                'thresholds' => [
                    ['label' => 'OK',      'severity' => 'ok',       'color' => '#10B981', 'min' => 1383.0, 'max' => 1391.0, 'sort' => 1],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => null,   'max' => 1383.0, 'sort' => 2],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => 1391.0, 'max' => null,   'sort' => 3],
                ],
            ],
            [
                'code' => 'cant', 'name' => 'Querneigung', 'unit' => 'mm',
                'column_index' => 8, 'sort_order' => 7,
                // T1/T2 min -160 max 160 (T1==T2)
                'thresholds' => [
                    ['label' => 'OK',      'severity' => 'ok',       'color' => '#10B981', 'min' => -160.0, 'max' => 160.0, 'sort' => 1],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => null,   'max' => -160.0, 'sort' => 2],
                    ['label' => 'Außerh.', 'severity' => 'critical', 'color' => '#EF4444', 'min' => 160.0,  'max' => null,  'sort' => 3],
                ],
            ],
            [
                'code' => 'warp_1m', 'name' => 'Verwindung 1m', 'unit' => 'mm',
                'column_index' => 9, 'sort_order' => 8,
                // T1 max 15 | T2 max 24
                'thresholds' => [
                    ['label' => 'OK',      'severity' => 'ok',       'color' => '#10B981', 'min' => 0.0,  'max' => 15.0, 'sort' => 1],
                    ['label' => 'Warnung', 'severity' => 'warning',  'color' => '#F59E0B', 'min' => 15.0, 'max' => 24.0, 'sort' => 2],
                    ['label' => 'Krit.',   'severity' => 'critical', 'color' => '#EF4444', 'min' => 24.0, 'max' => null, 'sort' => 3],
                ],
            ],
            [
                'code' => 'warp_3m', 'name' => 'Verwindung 3m', 'unit' => 'mm',
                'column_index' => 10, 'sort_order' => 9,
                // T1 max 15 | T2 max 24
                'thresholds' => [
                    ['label' => 'OK',      'severity' => 'ok',       'color' => '#10B981', 'min' => 0.0,  'max' => 15.0, 'sort' => 1],
                    ['label' => 'Warnung', 'severity' => 'warning',  'color' => '#F59E0B', 'min' => 15.0, 'max' => 24.0, 'sort' => 2],
                    ['label' => 'Krit.',   'severity' => 'critical', 'color' => '#EF4444', 'min' => 24.0, 'max' => null, 'sort' => 3],
                ],
            ],
        ];

        $this->createSensorsAndThresholds($model, $sensors);
    }

    // -----------------------------------------------------------------------

    private function createSensorsAndThresholds(InfGlmImportModel $model, array $sensors): void
    {
        // If sensors already exist, skip (idempotent)
        if ($model->sensors()->count() > 0) {
            $this->command->line("  ⏭ Sensoren bereits vorhanden für: {$model->name}");

            return;
        }

        foreach ($sensors as $sensorData) {
            $sensor = InfGlmSensor::create([
                'import_model_id' => $model->id,
                'code' => $sensorData['code'],
                'name' => $sensorData['name'],
                'unit' => $sensorData['unit'],
                'column_index' => $sensorData['column_index'],
                'sort_order' => $sensorData['sort_order'],
            ]);

            foreach ($sensorData['thresholds'] as $t) {
                InfGlmSensorThreshold::create([
                    'sensor_id' => $sensor->id,
                    'label' => $t['label'],
                    'severity' => $t['severity'],
                    'color' => $t['color'],
                    'min_value' => $t['min'],
                    'max_value' => $t['max'],
                    'sort_order' => $t['sort'],
                ]);
            }
        }

        $this->command->line("  ✓ {$model->sensors()->count()} Sensoren angelegt.");
    }
}
