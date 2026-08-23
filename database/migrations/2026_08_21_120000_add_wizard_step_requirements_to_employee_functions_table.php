<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_functions', function (Blueprint $table) {
            $table->boolean('requires_qualifications')->default(true)->after('requires_medical_exam');
            $table->boolean('requires_language_skills')->default(true)->after('requires_qualifications');
            $table->boolean('requires_monitoring')->default(true)->after('requires_language_skills');
        });
    }

    public function down(): void
    {
        Schema::table('employee_functions', function (Blueprint $table) {
            $table->dropColumn(['requires_qualifications', 'requires_language_skills', 'requires_monitoring']);
        });
    }
};
