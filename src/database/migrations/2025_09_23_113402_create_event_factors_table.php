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
        Schema::create('event_factors', function (Blueprint $table) {
            $table->id();
            $table->string('csv_id')->unique();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('name_de')->nullable();
            $table->text('definition')->nullable();
            $table->text('definition_de')->nullable();
            $table->string('type'); // 'contributing' or 'systemic'
            $table->string('broader')->nullable();
            $table->string('top_concept_of')->nullable();
            $table->string('color')->default('#6B7280');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_factors');
    }
};
