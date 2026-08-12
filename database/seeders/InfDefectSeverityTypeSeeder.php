<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Idempotently seeds the `inf_defect_severity_types` reference/lookup table.
 *
 * Auto-generated from the final row state produced by running all current
 * migrations (extracted 2026-08-11, ahead of a future migration squash —
 * see the migration-squash plan notes). Do not hand-edit generated rows;
 * regenerate from migrations if the source data changes.
 */
class InfDefectSeverityTypeSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['code' => 'critical', 'label' => 'Kritisch', 'color' => 'danger', 'sort_order' => 10, 'is_active' => true],
            ['code' => 'major', 'label' => 'Schwerwiegend', 'color' => 'warning', 'sort_order' => 20, 'is_active' => true],
            ['code' => 'minor', 'label' => 'Geringfügig', 'color' => 'info', 'sort_order' => 30, 'is_active' => true],
        ];

        foreach ($rows as $row) {
            DB::table('inf_defect_severity_types')->updateOrInsert(
                ['code' => $row['code']],
                array_merge($row, ['updated_at' => now()])
                    + ['created_at' => now()]
            );
        }
    }
}
