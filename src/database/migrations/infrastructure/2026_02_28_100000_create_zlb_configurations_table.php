<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB Configurations — Zugleitbetrieb Module
 * Defines a train control section (Zugleitstrecke) linked to an InfLine.
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_configurations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('inf_line_id')->nullable()->index();
            $table->string('name');
            $table->string('zugleiter_standort')->nullable()->comment('Location/designation of the Zugleiter position');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('inf_line_id')->references('id')->on('inf_lines')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_configurations');
    }
};
