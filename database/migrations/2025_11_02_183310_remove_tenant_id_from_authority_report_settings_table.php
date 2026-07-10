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
        Schema::table('authority_report_settings', function (Blueprint $table) {
            if (Schema::hasColumn('authority_report_settings', 'tenant_id')) {
                // SQLite's native DROP COLUMN errors on indexes that still
                // reference the column (Postgres cascades automatically).
                if (Schema::getConnection()->getDriverName() === 'sqlite') {
                    foreach (DB::select('PRAGMA index_list("authority_report_settings")') as $index) {
                        $cols = collect(DB::select('PRAGMA index_info("'.$index->name.'")'))->pluck('name');
                        if ($cols->contains('tenant_id')) {
                            DB::statement('DROP INDEX "'.$index->name.'"');
                        }
                    }
                }
                $table->dropColumn('tenant_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('authority_report_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable();
        });
    }
};
