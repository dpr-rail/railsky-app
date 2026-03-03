<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB Telephone Entry Logs — Audit trail for Fernsprechbuch entry changes
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_telephone_entry_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('zlb_telephone_entry_id')->index();
            $table->enum('action', ['created', 'invalidated', 'restored']);
            $table->unsignedBigInteger('action_by_user_id')->index();
            $table->timestamp('action_at')->useCurrent();
            $table->text('note')->nullable();

            $table->foreign('zlb_telephone_entry_id')->references('id')->on('zlb_telephone_entries')->cascadeOnDelete();
            $table->foreign('action_by_user_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_telephone_entry_logs');
    }
};
