<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB Entry Messages — Individual Zuglaufmeldungen per station per train entry
 * Types: Fe (Fahrerlaubnis), Ak (Ankunft), Ve (Verspätung), As (Abschnitt), etc.
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_entry_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('zlb_entry_id')->index();
            $table->unsignedBigInteger('zlb_station_config_id')->index();
            $table->enum('message_type', ['Fe', 'Ak', 'Ve', 'As', 'FsE', 'Rueckmeldung', 'sonstige'])
                ->comment('Meldungstyp: Fe=Fahrerlaubnis, Ak=Ankunft, Ve=Verspätungsmeldung, As=Abfahrtsmeldung, FsE=Fahrscheinentsendung, Rueckmeldung, sonstige');
            $table->unsignedTinyInteger('time_hour')->nullable()->comment('Hour of the message time (0-23)');
            $table->unsignedTinyInteger('time_minute')->nullable()->comment('Minute of the message time (0-59)');
            $table->unsignedBigInteger('recorded_by_user_id')->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('zlb_entry_id')->references('id')->on('zlb_entries')->cascadeOnDelete();
            $table->foreign('zlb_station_config_id')->references('id')->on('zlb_station_configs')->cascadeOnDelete();
            $table->foreign('recorded_by_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_entry_messages');
    }
};
