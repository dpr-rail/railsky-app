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
        // Skip for SQLite (testing environment)
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // Step 1: Migrate data from competency_types to qualification_types
        $competencyTypes = DB::table('competency_types')->get();

        foreach ($competencyTypes as $competencyType) {
            DB::table('qualification_types')->insert([
                'tenant_id' => 1, // Default tenant, adjust as needed
                'code' => $competencyType->code,
                'name' => $competencyType->name,
                'name_de' => $competencyType->name_de,
                'description' => $competencyType->description,
                'category' => $competencyType->category,
                'validity_months' => $competencyType->validity_months,
                'requires_medical' => $competencyType->requires_medical,
                'requires_exam' => $competencyType->requires_exam,
                'requirements' => $competencyType->requirements,
                'is_active' => $competencyType->is_active,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Step 2: Add temporary column to employee_qualifications
        Schema::table('employee_qualifications', function (Blueprint $table) {
            $table->unsignedBigInteger('qualification_type_id')->nullable()->after('competency_type_id');
        });

        // Step 3: Update employee_qualifications to reference qualification_types
        // Map old competency_type_id to new qualification_type_id based on code/name
        DB::statement('
            UPDATE employee_qualifications eq
            SET qualification_type_id = (
                SELECT qt.id
                FROM qualification_types qt
                INNER JOIN competency_types ct ON ct.code = qt.code
                WHERE ct.id = eq.competency_type_id
                LIMIT 1
            )
        ');

        // Step 4: Drop old column and rename new one
        Schema::table('employee_qualifications', function (Blueprint $table) {
            $table->dropColumn('competency_type_id');
        });

        Schema::table('employee_qualifications', function (Blueprint $table) {
            $table->renameColumn('qualification_type_id', 'competency_type_id');
        });

        // Step 5: Add foreign key constraint
        Schema::table('employee_qualifications', function (Blueprint $table) {
            $table->foreign('competency_type_id')->references('id')->on('qualification_types');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove foreign key
        Schema::table('employee_qualifications', function (Blueprint $table) {
            $table->dropForeign(['competency_type_id']);
        });

        // This is a complex rollback - would need to restore original structure
        // For now, throw an exception to prevent accidental rollback
        throw new Exception('This migration cannot be safely rolled back. Please restore from backup if needed.');
    }
};
