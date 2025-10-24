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
        Schema::table('security_events', function (Blueprint $table) {
            // Add foreign key columns for relationships
            if (!Schema::hasColumn('security_events', 'event_type_id')) {
                $table->foreignId('event_type_id')->nullable()->constrained()->onDelete('set null');
            }
            if (!Schema::hasColumn('security_events', 'severity_level_id')) {
                $table->foreignId('severity_level_id')->nullable()->constrained()->onDelete('set null');
            }
            if (!Schema::hasColumn('security_events', 'event_status_id')) {
                $table->foreignId('event_status_id')->nullable()->constrained()->onDelete('set null');
            }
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

        Schema::table('security_events', function (Blueprint $table) {
            $table->dropForeign(['event_type_id']);
            $table->dropForeign(['severity_level_id']);
            $table->dropForeign(['event_status_id']);
            $table->dropColumn(['event_type_id', 'severity_level_id', 'event_status_id']);
        });
    }
};
