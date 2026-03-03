<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add track_code to ZLB Entry Messages for multi-track station support.
 * Stores which track the train is occupying at a station.
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zlb_entry_messages', function (Blueprint $table) {
            $table->string('track_code', 50)->nullable()->after('message_type')
                ->comment('Track identifier for multi-track stations (e.g. "Gleis 1")');
        });
    }

    public function down(): void
    {
        Schema::table('zlb_entry_messages', function (Blueprint $table) {
            $table->dropColumn('track_code');
        });
    }
};
