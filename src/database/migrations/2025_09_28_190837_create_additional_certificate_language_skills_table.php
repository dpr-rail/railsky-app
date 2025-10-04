<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('additional_certificate_language_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('additional_certificate_id')->constrained()->onDelete('cascade');
            $table->foreignId('language_skill_id')->constrained()->onDelete('cascade');
            $table->string('level')->nullable(); // Override level if needed
            $table->timestamps();

            $table->unique(['additional_certificate_id', 'language_skill_id'], 'ac_lang_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('additional_certificate_language_skills');
    }
};
