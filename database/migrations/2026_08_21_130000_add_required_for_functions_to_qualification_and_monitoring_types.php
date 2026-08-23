<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mirrors the existing `medical_examination_types.required_for_functions` json column:
        // an empty/null value means the entry is selectable for every function (no restriction),
        // a non-empty array of EmployeeFunction IDs restricts it to those functions only.
        Schema::table('qualification_types', function (Blueprint $table) {
            $table->json('required_for_functions')->nullable()->after('requirements');
        });

        Schema::table('monitoring_cycles', function (Blueprint $table) {
            $table->json('required_for_functions')->nullable()->after('description_de');
        });
    }

    public function down(): void
    {
        Schema::table('qualification_types', function (Blueprint $table) {
            $table->dropColumn('required_for_functions');
        });

        Schema::table('monitoring_cycles', function (Blueprint $table) {
            $table->dropColumn('required_for_functions');
        });
    }
};
