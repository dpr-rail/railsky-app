<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->string('track_id', 50)->index();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('track_type');
            $table->decimal('length', 10, 2)->nullable();
            $table->string('gauge', 10)->nullable();
            $table->integer('max_speed')->nullable();
            $table->string('electrification_type')->nullable();
            $table->string('status');
            $table->foreignId('operational_point_from')->nullable()->constrained('operational_points')->onDelete('set null');
            $table->foreignId('operational_point_to')->nullable()->constrained('operational_points')->onDelete('set null');
            $table->json('geometry')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'track_id']);
            $table->index(['tenant_id', 'track_type']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tracks');
    }
};
