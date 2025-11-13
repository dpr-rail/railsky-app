<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('key');
            $table->string('locale', 5);
            $table->text('value');
            $table->string('group')->nullable();
            $table->text('context')->nullable();
            $table->text('notes')->nullable();
            $table->json('placeholders')->nullable();
            $table->boolean('is_html')->default(false);
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->unique(['key', 'locale']);
            $table->index(['locale', 'group']);
            $table->index('key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
