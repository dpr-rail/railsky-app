<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB Entry Ril408 — Ril 408 columns for border stations interfacing with Zugmeldebetrieb
 * Appears on the LEFT for the start station and/or RIGHT for the end station.
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_entry_ril408', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('zlb_entry_id')->index();
            $table->unsignedBigInteger('zlb_station_config_id')->index()
                ->comment('Reference to the border station with has_ril408_interface=true');
            $table->enum('side', ['left', 'right'])
                ->comment('left = start of Zugleitstrecke (Ril408 columns on left), right = end (columns on right)');

            // Annahme (receipt of train notification)
            $table->unsignedTinyInteger('annahme_h')->nullable();
            $table->unsignedTinyInteger('annahme_m')->nullable();

            // Gemeldete Abfahrt (reported departure)
            $table->unsignedTinyInteger('gemeldete_abfahrt_h')->nullable();
            $table->unsignedTinyInteger('gemeldete_abfahrt_m')->nullable();

            // Abfahrt / Fahrerlaubnis
            $table->unsignedTinyInteger('abfahrt_h')->nullable();
            $table->unsignedTinyInteger('abfahrt_m')->nullable();

            // Rückmeldung
            $table->unsignedTinyInteger('rueckmeldung_h')->nullable();
            $table->unsignedTinyInteger('rueckmeldung_m')->nullable();

            $table->foreign('zlb_entry_id')->references('id')->on('zlb_entries')->cascadeOnDelete();
            $table->foreign('zlb_station_config_id')->references('id')->on('zlb_station_configs')->cascadeOnDelete();

            $table->unique(['zlb_entry_id', 'zlb_station_config_id', 'side']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_entry_ril408');
    }
};
