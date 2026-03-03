<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB Books — One Zugmeldebuch per day per Zugleiter
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_books', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('zlb_configuration_id')->index();
            $table->date('date');
            $table->unsignedBigInteger('zugleiter_user_id')->nullable()->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->string('pdf_path')->nullable()->comment('Path to generated PDF after book closure');
            $table->timestamps();

            $table->foreign('zlb_configuration_id')->references('id')->on('zlb_configurations')->cascadeOnDelete();
            $table->foreign('zugleiter_user_id')->references('id')->on('users')->nullOnDelete();

            $table->index(['zlb_configuration_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_books');
    }
};
