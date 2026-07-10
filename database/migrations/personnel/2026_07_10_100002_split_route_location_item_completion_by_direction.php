<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Splits completed_repetitions into two independent counters so outbound and return-trip
     * learning sessions are tracked separately (per spec: the required_repetitions count applies
     * separately to each direction when applies_to_return_trip is true — previously both
     * directions shared one counter, so e.g. 3x outbound alone could satisfy a 3-outbound +
     * 3-return requirement).
     *
     * Backfill note: existing completed_repetitions has no direction info, so it's copied
     * entirely into completed_repetitions_outbound (return starts at 0). This never overstates
     * completion — for applies_to_return_trip items it will look less complete than before until
     * new return-trip sessions are logged, which is the safe direction to be wrong in.
     */
    public function up(): void
    {
        Schema::table('training_assignment_route_location_items', function (Blueprint $table) {
            $table->unsignedInteger('completed_repetitions_outbound')->default(0)->after('completed_repetitions');
            $table->unsignedInteger('completed_repetitions_return')->default(0)->after('completed_repetitions_outbound');
        });

        DB::table('training_assignment_route_location_items')->update([
            'completed_repetitions_outbound' => DB::raw('completed_repetitions'),
        ]);

        Schema::table('training_assignment_route_location_items', function (Blueprint $table) {
            $table->dropColumn('completed_repetitions');
        });
    }

    public function down(): void
    {
        Schema::table('training_assignment_route_location_items', function (Blueprint $table) {
            $table->integer('completed_repetitions')->default(0)->after('required_repetitions');
        });

        DB::statement('UPDATE training_assignment_route_location_items SET completed_repetitions = completed_repetitions_outbound + completed_repetitions_return');

        Schema::table('training_assignment_route_location_items', function (Blueprint $table) {
            $table->dropColumn(['completed_repetitions_outbound', 'completed_repetitions_return']);
        });
    }
};
