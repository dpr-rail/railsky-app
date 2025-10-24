<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('employee_monitoring_event_executions', function (Blueprint $table) {
            // For Flutter app offline sync support
            $table->uuid('offline_id')->nullable()->unique()->comment('UUID for offline-created records');
            $table->timestamp('synced_at')->nullable()->comment('Last successful sync timestamp');
            $table->timestamp('last_modified_at')->nullable()->comment('Last modification timestamp for conflict detection');
            $table->boolean('is_synced')->default(true)->comment('Whether record is synced with server');

            // Add index for sync queries
            $table->index(['is_synced', 'last_modified_at']);
        });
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

        Schema::table('employee_monitoring_event_executions', function (Blueprint $table) {
            $table->dropIndex(['is_synced', 'last_modified_at']);
            $table->dropColumn(['offline_id', 'synced_at', 'last_modified_at', 'is_synced']);
        });
    }
};
