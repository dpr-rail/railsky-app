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
        Schema::create('monitoring_event_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code')->unique(); // z.B. 'fahrtbeobachtung', 'gespraech', 'test'
            $table->string('name'); // "Fahrtbeobachtung", "Mitarbeitergespräch", etc.
            $table->string('name_de')->nullable();
            $table->text('description')->nullable();
            $table->text('description_de')->nullable();

            // Sichtbarkeitsregeln: welche Employee Functions können Events dieses Typs sehen
            $table->json('visible_to_functions')->nullable(); // Array von function IDs/codes

            // Standard-Evaluationskriterien für Events dieses Typs
            $table->json('default_evaluation_criteria')->nullable();

            // Konfiguration
            $table->boolean('requires_location')->default(false);
            $table->boolean('requires_documentation')->default(false);
            $table->boolean('allows_scoring')->default(true);
            $table->integer('default_max_score')->default(100);

            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'code']);
            $table->index(['is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monitoring_event_types');
    }
};
