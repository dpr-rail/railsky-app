<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inf_timetable_stop_defaults', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained('inf_lines')->cascadeOnDelete();
            $table->foreignId('element_id')->constrained('inf_elements')->cascadeOnDelete()
                ->comment('Betriebsstelle (operational_point)');
            $table->string('direction', 20)->default('both')
                ->comment('ascending | descending | both');
            $table->foreignId('stop_type_id')->nullable()->constrained('inf_stop_types')->nullOnDelete()
                ->comment('Standard-Haltart für diese Betriebsstelle in dieser Richtung');
            $table->string('default_platform', 50)->nullable()
                ->comment('Standard-Gleis für diese Betriebsstelle in dieser Richtung');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['line_id', 'element_id', 'direction']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inf_timetable_stop_defaults');
    }
};
