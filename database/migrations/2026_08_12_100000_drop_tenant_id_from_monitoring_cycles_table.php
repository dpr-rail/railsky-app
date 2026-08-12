<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * monitoring_cycles.tenant_id was never used for any real data scoping in
 * this single-tenant installation — MonitoringCycle, its factory, and the
 * one Filament page that wrote to it have all been updated to stop
 * referencing it. Defensive/driver-guarded because the two schema dumps
 * disagree here: the Postgres dump already lacks this column (dropped from
 * the source database at some point without ever going through a
 * migration), while the SQLite dump still has it as NOT NULL (built fresh
 * from the original create-table migration, which did include it).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('monitoring_cycles', 'tenant_id')) {
            return;
        }

        Schema::table('monitoring_cycles', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('monitoring_cycles', 'tenant_id')) {
            return;
        }

        Schema::table('monitoring_cycles', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->after('id');
        });
    }
};
