<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB Remarks — Column 11: Meldungen und Vermerke (free-text remarks per entry)
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_remarks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('zlb_entry_id')->index();
            $table->text('remark_text');
            $table->unsignedBigInteger('recorded_by_user_id')->nullable()->index();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('zlb_entry_id')->references('id')->on('zlb_entries')->cascadeOnDelete();
            $table->foreign('recorded_by_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_remarks');
    }
};
