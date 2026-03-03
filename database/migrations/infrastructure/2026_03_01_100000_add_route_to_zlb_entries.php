<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add start/end station to ZLB entries for per-train route tracking.
 * start_station_config_id = where the train enters the ZLB section
 * end_station_config_id   = where the train exits the ZLB section
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('zlb_entries')) {
            return; // ZLB module not installed on this tenant
        }

        Schema::table('zlb_entries', function (Blueprint $table) {
            if (! Schema::hasColumn('zlb_entries', 'start_station_config_id')) {
                $table->unsignedBigInteger('start_station_config_id')
                    ->nullable()
                    ->after('direction')
                    ->comment('Station where this train enters the Zugleitstrecke');

                $table->foreign('start_station_config_id')
                    ->references('id')->on('zlb_station_configs')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('zlb_entries', 'end_station_config_id')) {
                $table->unsignedBigInteger('end_station_config_id')
                    ->nullable()
                    ->after('start_station_config_id')
                    ->comment('Station where this train exits the Zugleitstrecke');

                $table->foreign('end_station_config_id')
                    ->references('id')->on('zlb_station_configs')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('zlb_entries')) {
            return;
        }

        Schema::table('zlb_entries', function (Blueprint $table) {
            if (Schema::hasColumn('zlb_entries', 'start_station_config_id')) {
                $table->dropForeign(['start_station_config_id']);
                $table->dropColumn('start_station_config_id');
            }
            if (Schema::hasColumn('zlb_entries', 'end_station_config_id')) {
                $table->dropForeign(['end_station_config_id']);
                $table->dropColumn('end_station_config_id');
            }
        });
    }
};
