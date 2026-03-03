<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB Section Lock Logs — Audit trail for all section lock status changes
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_section_lock_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('zlb_section_lock_id')->index();
            $table->enum('action', ['locked', 'unlocked', 'modified']);
            $table->unsignedBigInteger('action_by_user_id')->index();
            $table->timestamp('action_at')->useCurrent();
            $table->text('reason_note')->nullable();

            $table->foreign('zlb_section_lock_id')->references('id')->on('zlb_section_locks')->cascadeOnDelete();
            $table->foreign('action_by_user_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_section_lock_logs');
    }
};
