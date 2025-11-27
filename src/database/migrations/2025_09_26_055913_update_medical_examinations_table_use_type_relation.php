<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('medical_examinations', 'examination_type')) {
            // medical_examination_type_id column already exists, just migrate data

            // Migrate existing data - map old examination_type strings to medical_examination_type_id
            $typeMapping = [
                'g25' => 'G25',
                'g37' => 'G37',
                'g41' => 'G41',
                'g20' => 'G20',
                'g24' => 'G24',
                'g35' => 'G35',
                'g42' => 'G42',
                'psycho' => 'PSYCHO',
                'drug_test' => 'DRUG',
                'alcohol_test' => 'ALCOHOL',
                'general' => 'GENERAL',
            ];

            foreach ($typeMapping as $oldType => $code) {
                // Find the medical examination type by code
                $typeId = DB::table('medical_examination_types')
                    ->where('code', $code)
                    ->value('id');

                if ($typeId) {
                    // Update all medical examinations with this old type
                    DB::table('medical_examinations')
                        ->where('examination_type', $oldType)
                        ->update(['medical_examination_type_id' => $typeId]);
                }
            }

            // Make medical_examination_type_id required and drop old column
            Schema::table('medical_examinations', function (Blueprint $table) {
                $table->unsignedBigInteger('medical_examination_type_id')->nullable(false)->change();
                $table->dropIndex('medical_examinations_employee_id_examination_type_index');
                $table->dropColumn('examination_type');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {

        // Skip for SQLite (testing environment)

        if (Schema::getConnection()->getDriverName() === 'sqlite') {

            return;

        }

        Schema::table('medical_examinations', function (Blueprint $table) {
            // Add back the old column
            $table->string('examination_type')->after('employee_id');
            // Make medical_examination_type_id nullable again
            $table->unsignedBigInteger('medical_examination_type_id')->nullable()->change();
        });

        // Reverse map the data
        $reverseMapping = [
            'G25' => 'g25',
            'G37' => 'g37',
            'G41' => 'g41',
            'G20' => 'g20',
            'G24' => 'g24',
            'G35' => 'g35',
            'G42' => 'g42',
            'PSYCHO' => 'psycho',
            'DRUG' => 'drug_test',
            'ALCOHOL' => 'alcohol_test',
            'GENERAL' => 'general',
        ];

        foreach ($reverseMapping as $code => $oldType) {
            $typeId = DB::table('medical_examination_types')
                ->where('code', $code)
                ->value('id');

            if ($typeId) {
                DB::table('medical_examinations')
                    ->where('medical_examination_type_id', $typeId)
                    ->update(['examination_type' => $oldType]);
            }
        }
    }
};
