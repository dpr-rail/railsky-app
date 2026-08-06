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
        // 1. Remove evaluation_criteria from monitoring_cycles
        Schema::table('monitoring_cycles', function (Blueprint $table) {
            $table->dropColumn(['cycle_type', 'evaluation_criteria']);
        });

        // SQLite's native DROP COLUMN errors on indexes that still reference
        // the column being dropped below (Postgres/MySQL cascade automatically).
        // monitoring_events has a ['tenant_id', 'event_type'] composite index.
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            foreach (DB::select('PRAGMA index_list("monitoring_events")') as $index) {
                $cols = collect(DB::select('PRAGMA index_info("'.$index->name.'")'))->pluck('name');
                if ($cols->contains('event_type')) {
                    DB::statement('DROP INDEX "'.$index->name.'"');
                }
            }
        }

        // 2. Add visibility rules and other fields to monitoring_events
        Schema::table('monitoring_events', function (Blueprint $table) {
            // Event-Typ bestimmt Art der Veranstaltung und Sichtbarkeitsregeln
            $table->dropColumn('event_type'); // Remove old enum
            $table->foreignId('monitoring_event_type_id')->after('monitoring_cycle_id')->constrained()->cascadeOnDelete();

            // Die Sichtbarkeitsregeln werden jetzt über den Event Type bestimmt
            // evaluation_criteria bleibt hier - richtig!
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Complex rollback
        throw new \Exception('Complex rollback - restore from backup if needed.');
    }
};
