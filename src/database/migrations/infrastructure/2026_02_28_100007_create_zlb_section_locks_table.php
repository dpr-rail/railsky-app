<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB Section Locks — Track section closures (Streckensperrungen)
 * When active, no Fahrerlaubnis can be granted for the affected section.
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_section_locks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('zlb_book_id')->index();
            $table->unsignedBigInteger('zlb_station_config_id')->index()
                ->comment('The station BEFORE the locked section (lock extends to the next station)');
            $table->enum('lock_type', ['Ereignis', 'Baugleis', 'Inspektion', 'technische_Stoerung', 'sonstige']);
            $table->text('reason_text')->nullable();
            $table->timestamp('locked_from');
            $table->timestamp('locked_until')->nullable();
            $table->boolean('requires_elevated_permission')->default(false)
                ->comment('Only users with role zlb_supervisor or higher can manage this lock');
            $table->unsignedBigInteger('locked_by_user_id')->index();
            $table->unsignedBigInteger('unlocked_by_user_id')->nullable()->index();
            $table->timestamp('unlocked_at')->nullable();
            $table->enum('status', ['active', 'lifted'])->default('active');
            $table->timestamps();

            $table->foreign('zlb_book_id')->references('id')->on('zlb_books')->cascadeOnDelete();
            $table->foreign('zlb_station_config_id')->references('id')->on('zlb_station_configs')->cascadeOnDelete();
            $table->foreign('locked_by_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('unlocked_by_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_section_locks');
    }
};
