<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB Station Configs — Zuglaufstellen + Abschnitte
 * Defines the operational points (Betriebsstellen) within a Zugleitstrecke,
 * their order, staffing status, and section operation mode.
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_station_configs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('zlb_configuration_id')->index();
            $table->unsignedBigInteger('inf_element_id')->nullable()->index()->comment('Reference to InfElement (Betriebsstelle)');
            $table->unsignedInteger('sort_order')->default(0)->comment('Left-to-right order in the Zugmeldebuch table');
            $table->boolean('is_staffed')->default(true)->comment('Staffed station (besetzt=true, grey background) or unstaffed (unbesetzt=false, white)');
            $table->enum('section_operation_mode_to_next', ['zlb', 'zmb'])->default('zlb')
                ->comment('Operation mode of the section TOWARDS next station: zlb=Zugleitbetrieb (Ril 436), zmb=Zugmeldebetrieb (Ril 408)');
            $table->boolean('has_ril408_interface')->default(false)
                ->comment('Station borders the Zugleitstrecke and interfaces with Ril 408 neighbour');
            $table->boolean('is_start_station')->default(false)->comment('First station of the Zugleitstrecke — Ril 408 columns appear on the LEFT');
            $table->boolean('is_end_station')->default(false)->comment('Last station of the Zugleitstrecke — Ril 408 columns appear on the RIGHT');
            $table->timestamps();

            $table->foreign('zlb_configuration_id')->references('id')->on('zlb_configurations')->cascadeOnDelete();
            $table->foreign('inf_element_id')->references('id')->on('inf_elements')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_station_configs');
    }
};
