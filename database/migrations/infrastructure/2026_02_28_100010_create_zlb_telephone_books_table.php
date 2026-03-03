<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB Telephone Books — Fernsprechbuch (corresponds to Vordruck 436.0001V02)
 * One book per station per day, maintained by the örtlicher BfFdl (öBfFdl).
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_telephone_books', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('zlb_configuration_id')->index();
            $table->unsignedBigInteger('zlb_station_config_id')->index();
            $table->date('date');
            $table->unsignedBigInteger('obffdl_user_id')->nullable()->index()->comment('örtlicher BfFdl user');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->foreign('zlb_configuration_id')->references('id')->on('zlb_configurations')->cascadeOnDelete();
            $table->foreign('zlb_station_config_id')->references('id')->on('zlb_station_configs')->cascadeOnDelete();
            $table->foreign('obffdl_user_id')->references('id')->on('users')->nullOnDelete();

            $table->index(['zlb_station_config_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_telephone_books');
    }
};
