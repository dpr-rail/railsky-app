<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB station location messages — predefined free-text messages per Zuglaufstelle.
 * Tenant admin configures these; user selects one to pre-fill section f) Freitext.
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_station_location_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('zlb_station_config_id');
            $table->text('message_text');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('zlb_station_config_id')
                ->references('id')->on('zlb_station_configs')
                ->cascadeOnDelete();

            $table->index(['zlb_station_config_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_station_location_messages');
    }
};
