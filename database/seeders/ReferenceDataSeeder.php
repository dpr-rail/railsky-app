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
            // Adds the BÜ Ne (level-crossing) element types (Lf6/Lf7/Lf7+BÜ signs, warning
            // beacon, Andreaskreuz) plus their own attributes — must run after
            // InfElementTypeSeeder, whose 'signal'/'trackside_equipment'/'railway_sign'
            // types it looks up as parent.
            InfBuVneElementTypeSeeder::class,
            // Service facility element types (Abstellgleis, Elektrant, Wasserstand, ...).
            InfServiceFacilityElementTypeSeeder::class,
            InfSymbolLibrarySeeder::class,
            InfDefectSeverityTypeSeeder::class,
        ]);
    }
}
