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
        $tables = [
            'event_types',
            'event_factors',
            'severity_levels',
            'event_statuses',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasColumn($tableName, 'tenant_id')) {
                // SQLite's native DROP COLUMN errors on indexes that still
                // reference the column (Postgres cascades automatically).
                if (Schema::getConnection()->getDriverName() === 'sqlite') {
                    foreach (DB::select('PRAGMA index_list("'.$tableName.'")') as $index) {
                        $cols = collect(DB::select('PRAGMA index_info("'.$index->name.'")'))->pluck('name');
                        if ($cols->contains('tenant_id')) {
                            DB::statement('DROP INDEX "'.$index->name.'"');
                        }
                    }
                }

                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('tenant_id');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'event_types',
            'event_factors',
            'severity_levels',
            'event_statuses',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('tenant_id')->nullable();
            });
        }
    }
};
