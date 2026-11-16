<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Serviceeinrichtungen (Abstellgleis, Elektrant, Wasserstand, Entsorgung, ...) werden
 * nicht als eigene Stammdatentabelle modelliert, sondern als Eigenschaft von
 * Elementtypen (Default) und Elementen (Override).
 *
 * Module: Infrastructure — Feature: inf_timetable_management
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_element_types', function (Blueprint $table) {
            $table->boolean('is_service_facility')->default(false)
                ->comment('Elemente dieses Typs sind bestellbare Serviceeinrichtungen (Default, pro Element überschreibbar)');
            $table->string('service_kind', 30)->nullable()
                ->comment('Art der Serviceeinrichtung: stabling, power, water, disposal, fuel, cleaning, other');
        });

        Schema::table('inf_elements', function (Blueprint $table) {
            $table->boolean('is_service_facility')->nullable()
                ->comment('null = Wert des Elementtyps übernehmen, sonst Override');
            $table->string('service_kind', 30)->nullable()
                ->comment('Überschreibt service_kind des Elementtyps');
            $table->unsignedBigInteger('reservail_service_id')->nullable()
                ->comment('ID der Serviceeinrichtung in Reservail');
        });
    }

    public function down(): void
    {
        Schema::table('inf_elements', function (Blueprint $table) {
            $table->dropColumn(['is_service_facility', 'service_kind', 'reservail_service_id']);
        });

        Schema::table('inf_element_types', function (Blueprint $table) {
            $table->dropColumn(['is_service_facility', 'service_kind']);
        });
    }
};
