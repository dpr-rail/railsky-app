<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TimetableManagementSeeder extends Seeder
{
    /**
     * Seeds standard stop types and ZLM types.
     * Run this seeder per tenant database after the timetable migrations.
     *
     * The BillableItem for inf_timetable_management is already seeded
     * by InfrastructureBillableItemsSeeder (in the central database).
     */
    public function run(): void
    {
        $this->seedStopTypes();
        $this->seedZuglaufmeldungTypes();
    }

    private function seedStopTypes(): void
    {
        $stopTypes = [
            ['code' => 'Hp',  'label_de' => 'Kundenhalt',    'label_en' => 'Customer Stop',    'show_in_buchfahrplan' => true,  'sort_order' => 1],
            ['code' => 'Bh',  'label_de' => 'Betriebshalt',  'label_en' => 'Operational Stop', 'show_in_buchfahrplan' => true,  'sort_order' => 2],
            ['code' => 'D',   'label_de' => 'Durchfahrt',    'label_en' => 'Passing',          'show_in_buchfahrplan' => false, 'sort_order' => 3],
            ['code' => 'Bds', 'label_de' => 'Bedarfshalt',   'label_en' => 'Request Stop',     'show_in_buchfahrplan' => true,  'sort_order' => 4],
        ];

        foreach ($stopTypes as $type) {
            DB::table('inf_stop_types')->updateOrInsert(
                ['code' => $type['code']],
                array_merge($type, [
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }

    private function seedZuglaufmeldungTypes(): void
    {
        $types = [
            ['code' => 'Zf Fe',    'label' => 'Zugfahrt Fernanzeige',                                 'use_for_regular' => true,  'use_for_crossing' => false, 'use_for_overtaking' => false, 'sort_order' => 1],
            ['code' => 'Zf Ak',    'label' => 'Zugfahrt Ankunft',                                     'use_for_regular' => true,  'use_for_crossing' => false, 'use_for_overtaking' => false, 'sort_order' => 2],
            ['code' => 'Zf Am',    'label' => 'Zugfahrt Abmeldung',                                   'use_for_regular' => true,  'use_for_crossing' => false, 'use_for_overtaking' => false, 'sort_order' => 3],
            ['code' => 'Zf Ak+Fe', 'label' => 'Zugfahrt Ankunft + Fernanzeige (Kreuzung/Überholung)', 'use_for_regular' => false, 'use_for_crossing' => true,  'use_for_overtaking' => true,  'sort_order' => 4],
            ['code' => 'Zf Vm',    'label' => 'Zugfahrt Verspätungsmeldung',                          'use_for_regular' => true,  'use_for_crossing' => false, 'use_for_overtaking' => false, 'sort_order' => 5],
            ['code' => 'Zf Re',    'label' => 'Zugfahrt Rückmeldung',                                 'use_for_regular' => true,  'use_for_crossing' => false, 'use_for_overtaking' => false, 'sort_order' => 6],
        ];

        foreach ($types as $type) {
            DB::table('inf_zuglaufmeldung_types')->updateOrInsert(
                ['code' => $type['code']],
                array_merge($type, [
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
