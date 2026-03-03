<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add ZLB SMS settings to tenants table.
 * Stored as JSON, contains provider config for ZLB-Befehl SMS dispatch.
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->jsonb('zlb_sms_settings')->nullable()->after('timetable_recipients')
                ->comment('SMS provider config for ZLB-Befehl PIN dispatch: {provider, api_key, api_secret, sender_number, pin_length, pin_validity_minutes, custom_endpoint}');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('zlb_sms_settings');
        });
    }
};
