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
        Schema::create('monitoring_event_criteria_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_monitoring_event_execution_id')->constrained()->cascadeOnDelete();
            $table->string('criteria_name'); // Name des Bewertungskriteriums
            $table->string('criteria_code')->nullable(); // Optionaler Code für das Kriterium
            $table->decimal('score', 5, 2); // Bewertung für dieses Kriterium
            $table->decimal('max_score', 5, 2); // Maximale Punktzahl für dieses Kriterium
            $table->text('notes')->nullable(); // Notizen zu diesem spezifischen Kriterium
            $table->json('additional_data')->nullable(); // Zusätzliche strukturierte Daten
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'employee_monitoring_event_execution_id']);
            $table->index(['criteria_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monitoring_event_criteria_results');
    }
};
