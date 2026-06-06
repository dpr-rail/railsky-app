<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migrates road_type and technical_security from inf_level_crossings
 * to the InfElement EAV attribute system (element_type_id = 16 = level_crossing).
 *
 * After this migration:
 * - inf_level_crossings.road_type and .technical_security are DROPPED
 * - InfElement attributes for level_crossing include BÜV-NE-specific enums
 * - Existing data is migrated to inf_element_attribute_values
 */
return new class extends Migration
{
    // Level crossing element type ID
    const ELEMENT_TYPE_ID = 16;

    public function up(): void
    {
        // ── 1. Update road_type attribute enum values (RailML → BÜV NE) ────────
        DB::table('inf_element_type_attributes')
            ->where('element_type_id', self::ELEMENT_TYPE_ID)
            ->where('attribute_code', 'road_type')
            ->update([
                'label_de' => 'Art des Weges',
                'label_en' => 'Road Type',
                'enum_options' => json_encode([
                    ['value' => 'bundesstrasse',              'label_de' => 'Bundesstraße',             'label_en' => 'Federal Road'],
                    ['value' => 'landesstrasse',              'label_de' => 'Landesstraße',             'label_en' => 'State Road'],
                    ['value' => 'kreisstrasse',               'label_de' => 'Kreisstraße',              'label_en' => 'District Road'],
                    ['value' => 'gemeindestrasse',            'label_de' => 'Gemeindestraße',           'label_en' => 'Municipal Road'],
                    ['value' => 'wirtschaftsweg_oeffentlich', 'label_de' => 'Wirtschaftsweg (öffentl.)', 'label_en' => 'Agricultural Road (public)'],
                    ['value' => 'wirtschaftsweg_privat',      'label_de' => 'Wirtschaftsweg (privat)',  'label_en' => 'Agricultural Road (private)'],
                    ['value' => 'privatweg',                  'label_de' => 'Privatweg',                'label_en' => 'Private Path'],
                    ['value' => 'feldweg',                    'label_de' => 'Feldweg',                  'label_en' => 'Field Track'],
                    ['value' => 'fussweg',                    'label_de' => 'Fußweg',                   'label_en' => 'Footpath'],
                    ['value' => 'sonstiger',                  'label_de' => 'Sonstiger',                'label_en' => 'Other'],
                ]),
                'updated_at' => now(),
            ]);

        // ── 2. Add technical_security attribute (if not already present) ────────
        $exists = DB::table('inf_element_type_attributes')
            ->where('element_type_id', self::ELEMENT_TYPE_ID)
            ->where('attribute_code', 'technical_security')
            ->exists();

        if (! $exists) {
            // Determine next display_order for this element type
            $maxOrder = DB::table('inf_element_type_attributes')
                ->where('element_type_id', self::ELEMENT_TYPE_ID)
                ->max('display_order') ?? 0;

            DB::table('inf_element_type_attributes')->insert([
                'element_type_id' => self::ELEMENT_TYPE_ID,
                'attribute_code' => 'technical_security',
                'label_de' => 'Technische Sicherung',
                'label_en' => 'Technical Security',
                'data_type' => 'enum',
                'is_required' => true,
                'default_value' => 'ntg',
                'display_order' => $maxOrder + 1,
                'show_in_list' => true,
                'enum_options' => json_encode([
                    ['value' => 'ntg',           'label_de' => 'Nicht technisch gesichert', 'label_en' => 'Not technically secured'],
                    ['value' => 'lzg',           'label_de' => 'Lichtzeichenanlage',        'label_en' => 'Light Signal'],
                    ['value' => 'halbschranken', 'label_de' => 'Halbschranken',             'label_en' => 'Half Barriers'],
                    ['value' => 'schranken',     'label_de' => 'Schranken',                 'label_en' => 'Full Barriers'],
                    ['value' => 'besetzt',       'label_de' => 'Posten besetzt',            'label_en' => 'Staffed'],
                    ['value' => 'sonstige',      'label_de' => 'Sonstige',                  'label_en' => 'Other'],
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // ── 3. Migrate existing data to inf_element_attribute_values ────────────
        $roadTypeAttr = DB::table('inf_element_type_attributes')
            ->where('element_type_id', self::ELEMENT_TYPE_ID)
            ->where('attribute_code', 'road_type')
            ->first();

        $techSecAttr = DB::table('inf_element_type_attributes')
            ->where('element_type_id', self::ELEMENT_TYPE_ID)
            ->where('attribute_code', 'technical_security')
            ->first();

        if ($roadTypeAttr && $techSecAttr) {
            $crossings = DB::table('inf_level_crossings')
                ->whereNotNull('inf_element_id')
                ->select('inf_element_id', 'road_type', 'technical_security')
                ->get();

            foreach ($crossings as $crossing) {
                // Migrate road_type
                if ($crossing->road_type) {
                    DB::table('inf_element_attribute_values')->updateOrInsert(
                        ['element_id' => $crossing->inf_element_id, 'attribute_id' => $roadTypeAttr->id],
                        ['value_string' => $crossing->road_type, 'updated_at' => now(), 'created_at' => now()]
                    );
                }

                // Migrate technical_security
                if ($crossing->technical_security) {
                    DB::table('inf_element_attribute_values')->updateOrInsert(
                        ['element_id' => $crossing->inf_element_id, 'attribute_id' => $techSecAttr->id],
                        ['value_string' => $crossing->technical_security, 'updated_at' => now(), 'created_at' => now()]
                    );
                }
            }
        }

        // ── 4. Drop the columns from inf_level_crossings ────────────────────────
        Schema::table('inf_level_crossings', function (Blueprint $table) {
            $table->dropColumn(['road_type', 'technical_security']);
        });
    }

    public function down(): void
    {
        // Restore columns
        Schema::table('inf_level_crossings', function (Blueprint $table) {
            $table->string('road_type', 50)->default('sonstiger')->after('km_rdb');
            $table->string('technical_security', 50)->default('ntg')->after('road_type');
        });

        // Restore data from element attribute values
        $roadTypeAttr = DB::table('inf_element_type_attributes')
            ->where('element_type_id', self::ELEMENT_TYPE_ID)
            ->where('attribute_code', 'road_type')
            ->first();

        $techSecAttr = DB::table('inf_element_type_attributes')
            ->where('element_type_id', self::ELEMENT_TYPE_ID)
            ->where('attribute_code', 'technical_security')
            ->first();

        if ($roadTypeAttr && $techSecAttr) {
            $crossings = DB::table('inf_level_crossings')
                ->whereNotNull('inf_element_id')
                ->get();

            foreach ($crossings as $crossing) {
                $roadType = DB::table('inf_element_attribute_values')
                    ->where('element_id', $crossing->inf_element_id)
                    ->where('attribute_id', $roadTypeAttr->id)
                    ->value('value_string');

                $techSec = DB::table('inf_element_attribute_values')
                    ->where('element_id', $crossing->inf_element_id)
                    ->where('attribute_id', $techSecAttr->id)
                    ->value('value_string');

                DB::table('inf_level_crossings')
                    ->where('id', $crossing->id)
                    ->update([
                        'road_type' => $roadType ?? 'sonstiger',
                        'technical_security' => $techSec ?? 'ntg',
                    ]);
            }
        }

        // Restore road_type enum to RailML values and remove technical_security
        DB::table('inf_element_type_attributes')
            ->where('element_type_id', self::ELEMENT_TYPE_ID)
            ->where('attribute_code', 'road_type')
            ->update([
                'label_de' => 'Straßentyp',
                'label_en' => 'Road Type',
                'enum_options' => json_encode([
                    ['value' => 'motorway',        'label_de' => 'Autobahn',         'label_en' => 'Motorway'],
                    ['value' => 'primaryRoad',     'label_de' => 'Bundesstraße',     'label_en' => 'Primary Road'],
                    ['value' => 'secondaryRoad',   'label_de' => 'Landstraße',       'label_en' => 'Secondary Road'],
                    ['value' => 'tertiaryRoad',    'label_de' => 'Gemeindestraße',   'label_en' => 'Tertiary Road'],
                    ['value' => 'footway',         'label_de' => 'Fußweg',           'label_en' => 'Footway'],
                    ['value' => 'cycleway',        'label_de' => 'Radweg',           'label_en' => 'Cycleway'],
                    ['value' => 'permissiveRoad',  'label_de' => 'Wirtschaftsweg',   'label_en' => 'Permissive Road'],
                ]),
                'updated_at' => now(),
            ]);

        DB::table('inf_element_type_attributes')
            ->where('element_type_id', self::ELEMENT_TYPE_ID)
            ->where('attribute_code', 'technical_security')
            ->delete();
    }
};
