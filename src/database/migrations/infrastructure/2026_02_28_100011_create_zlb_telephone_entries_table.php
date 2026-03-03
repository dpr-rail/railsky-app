<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB Telephone Entries — Individual entries in the Fernsprechbuch
 * Invalidated entries remain visible but greyed out — never deleted.
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_telephone_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('zlb_telephone_book_id')->index();
            $table->unsignedSmallInteger('sequence_number');
            $table->unsignedTinyInteger('time_hour');
            $table->unsignedTinyInteger('time_minute');
            $table->string('conversation_partner')->comment('Gesprächspartner');
            $table->string('zug_or_rf')->nullable()->comment('Zugnummer or "Rf" (Rangierfahrt)');
            $table->string('zuglaufstelle')->nullable()->comment('Zuglaufstelle referenced in the message');
            $table->enum('message_type', ['Fe', 'Ak', 'Ve', 'As', 'FsE', 'sonstige']);
            $table->text('message_text')->comment('Wortlaut der Meldung');
            $table->text('notes')->nullable();
            $table->enum('status', ['valid', 'invalidated'])->default('valid');
            $table->timestamp('invalidated_at')->nullable();
            $table->unsignedBigInteger('invalidated_by_user_id')->nullable()->index();
            $table->text('invalidation_reason')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable()->index();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();

            $table->foreign('zlb_telephone_book_id')->references('id')->on('zlb_telephone_books')->cascadeOnDelete();
            $table->foreign('invalidated_by_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('created_by_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_telephone_entries');
    }
};
