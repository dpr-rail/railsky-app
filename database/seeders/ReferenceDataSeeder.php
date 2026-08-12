<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Groups the reference/lookup-table seeders that used to be populated as a
 * side effect of running certain core migrations (before those migrations'
 * schema-creation and data-seeding responsibilities were split apart — see
 * the migration-squash plan notes). Used both by DatabaseSeeder (real
 * installs) and by the test suite (via TestCase::$seeder), so tests get the
 * same baseline reference data without depending on migration-embedded
 * inserts that a schema-dump baseline wouldn't carry forward.
 */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            NationalitySeeder::class,
            // InfElementTypeSeeder must run before InfElementTypeAttributeSeeder —
            // the latter's element_type_id is a real FK into the former's rows.
            InfElementTypeSeeder::class,
            InfElementTypeAttributeSeeder::class,
            InfSymbolLibrarySeeder::class,
            InfDefectSeverityTypeSeeder::class,
        ]);
    }
}
