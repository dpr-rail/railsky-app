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
        Schema::create('user_operating_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('operating_unit_id')->constrained()->onDelete('cascade');
            $table->string('role')->nullable(); // Additional role within this operating unit
            $table->json('permissions')->nullable(); // Unit-specific permissions
            $table->boolean('is_manager')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'operating_unit_id']);
            $table->index(['operating_unit_id', 'is_manager']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_operating_units');
    }
};
