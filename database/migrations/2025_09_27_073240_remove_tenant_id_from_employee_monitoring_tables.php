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
        // Remove tenant_id from employee_monitoring_event_executions
        if (Schema::hasColumn('employee_monitoring_event_executions', 'tenant_id')) {
            Schema::table('employee_monitoring_event_executions', function (Blueprint $table) {
                $table->dropIndex(['tenant_id', 'employee_monitoring_id']);
                $table->dropIndex(['tenant_id', 'monitoring_event_id']);
                $table->dropColumn('tenant_id');
            });
        }

        // Remove tenant_id from employee_monitorings
        if (Schema::hasColumn('employee_monitorings', 'tenant_id')) {
            // SQLite's native DROP COLUMN errors on indexes that still
            // reference the column (Postgres cascades automatically).
            if (Schema::getConnection()->getDriverName() === 'sqlite') {
                foreach (DB::select('PRAGMA index_list("employee_monitorings")') as $index) {
                    $cols = collect(DB::select('PRAGMA index_info("'.$index->name.'")'))->pluck('name');
                    if ($cols->contains('tenant_id')) {
                        DB::statement('DROP INDEX "'.$index->name.'"');
                    }
                }
            }

            Schema::table('employee_monitorings', function (Blueprint $table) {
                $table->dropColumn('tenant_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Add tenant_id back to employee_monitorings
        Schema::table('employee_monitorings', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->after('id');
        });

        // Add tenant_id back to employee_monitoring_event_executions
        Schema::table('employee_monitoring_event_executions', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->after('id');
            $table->index(['tenant_id', 'employee_monitoring_id']);
            $table->index(['tenant_id', 'monitoring_event_id']);
        });
    }
};
