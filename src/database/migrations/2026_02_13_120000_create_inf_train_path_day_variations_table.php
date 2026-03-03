<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Day-level overrides for individual operating days of a train path.
 * When a train path runs on e.g. 200 days and one day needs different stop times,
 * a variation record is stored here. The stops_json overrides the base path's stops
 * for that specific date.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inf_train_path_day_variations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('train_path_id')
                ->constrained('inf_train_paths')
                ->cascadeOnDelete();
            $table->date('operating_date');
            $table->text('stops_json');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['train_path_id', 'operating_date']);
            $table->index('train_path_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inf_train_path_day_variations');
    }
};
