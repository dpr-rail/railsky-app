<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Change zlb_entry_messages.message_type from enum to varchar(50).
 *
 * The original enum only allowed ['Fe', 'Ak', 'Ve', 'As', 'FsE', 'Rueckmeldung', 'sonstige'].
 * InfZuglaufmeldungType records can have arbitrary codes (e.g. "Zf Vm") that need to be stored
 * directly as message_type — hence the enum restriction must be removed.
 *
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        // PostgreSQL enums are implemented as CHECK constraints — drop it first.
        DB::statement('ALTER TABLE zlb_entry_messages DROP CONSTRAINT IF EXISTS zlb_entry_messages_message_type_check');

        Schema::table('zlb_entry_messages', function (Blueprint $table) {
            $table->string('message_type', 50)->change();
        });
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('zlb_entry_messages', function (Blueprint $table) {
            $table->string('message_type', 50)->change();
        });

        DB::statement("
            ALTER TABLE zlb_entry_messages
            ADD CONSTRAINT zlb_entry_messages_message_type_check
            CHECK (message_type IN ('Fe', 'Ak', 'Ve', 'As', 'FsE', 'Rueckmeldung', 'sonstige'))
        ");
    }
};
