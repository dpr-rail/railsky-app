<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_report_pins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('saved_report_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'saved_report_id']);
            $table->comment('Bereich: System (Report-Builder). Vom Benutzer an sein Dashboard angeheftete Reports.');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_report_pins');
    }
};
