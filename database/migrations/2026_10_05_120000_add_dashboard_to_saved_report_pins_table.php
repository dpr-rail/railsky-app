<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saved_report_pins', function (Blueprint $table) {
            // Module dashboard the report is pinned to: personnel, infrastructure or reports.
            $table->string('dashboard', 20)->default('personnel')->after('saved_report_id');
            $table->dropUnique(['user_id', 'saved_report_id']);
            $table->unique(['user_id', 'saved_report_id', 'dashboard']);
        });
    }

    public function down(): void
    {
        Schema::table('saved_report_pins', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'saved_report_id', 'dashboard']);
            $table->dropColumn('dashboard');
            $table->unique(['user_id', 'saved_report_id']);
        });
    }
};
