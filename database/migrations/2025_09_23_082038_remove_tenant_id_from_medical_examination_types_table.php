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
        Schema::table('medical_examination_types', function (Blueprint $table) {
            if (Schema::hasColumn('medical_examination_types', 'tenant_id')) {
                // SQLite's native DROP COLUMN errors on indexes that still
                // reference the column (Postgres cascades automatically).
                if (Schema::getConnection()->getDriverName() === 'sqlite') {
                    foreach (DB::select('PRAGMA index_list("medical_examination_types")') as $index) {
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
        Schema::table('medical_examination_types', function (Blueprint $table) {
            // Add tenant_id column back
            $table->foreignId('tenant_id')->nullable()->constrained()->onDelete('cascade');
        });
    }
};
