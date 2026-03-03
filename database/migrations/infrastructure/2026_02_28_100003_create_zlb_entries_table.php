<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB Entries — Triple-row train entries (Dreifachzeile) in the Zugmeldebuch
 * Each entry represents one train movement across the Zugleitstrecke.
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('zlb_book_id')->index();
            $table->unsignedSmallInteger('sequence_number')->comment('Running number within the book');
            $table->string('train_number')->comment('Zugnummer — sole reference to the train; no driver details stored');
            $table->unsignedBigInteger('inf_train_path_id')->nullable()->index()->comment('Optional link to planned InfTrainPath');
            $table->enum('direction', ['outbound', 'inbound'])->default('outbound')->comment('outbound = left-to-right, inbound = right-to-left in the book');
            $table->boolean('is_carryover')->default(false)->comment('Übertrag from previous book/day');
            $table->enum('entry_type', ['regular', 'crossing', 'overtaking'])->default('regular');
            $table->timestamp('drive_request_at')->nullable()->comment('Time the Tf requested permission to drive (Fahranfrage)');
            $table->jsonb('section_status_overview')->nullable()->comment('Quick-access cache: {station_config_id: occupied|free}');
            $table->timestamps();

            $table->foreign('zlb_book_id')->references('id')->on('zlb_books')->cascadeOnDelete();
            $table->foreign('inf_train_path_id')->references('id')->on('inf_train_paths')->nullOnDelete();

            $table->index(['zlb_book_id', 'sequence_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_entries');
    }
};
