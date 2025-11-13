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
        Schema::create('security_event_involved_persons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('security_event_id')->constrained()->onDelete('cascade');
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->enum('involvement_type', [
                'directly_involved',    // Direkt beteiligt
                'witness',              // Zeuge
                'affected',             // Betroffen
                'responsible',          // Verantwortlich
                'supervisor',           // Aufsichtsperson
                'other',                 // Sonstige
            ]);
            $table->enum('responsibility_level', [
                'not_responsible',      // Nicht verantwortlich
                'partially_responsible', // Teils verantwortlich
                'fully_responsible',    // Voll verantwortlich
                'unknown',               // Unbekannt/Wird ermittelt
            ])->default('unknown');
            $table->text('role_description')->nullable(); // Beschreibung der Rolle bei dem Ereignis
            $table->text('actions_taken')->nullable();    // Maßnahmen der Person während/nach dem Ereignis
            $table->text('statement')->nullable();        // Aussage der Person
            $table->boolean('statement_verified')->default(false); // Aussage verifiziert
            $table->datetime('statement_date')->nullable(); // Datum der Aussage
            $table->text('notes')->nullable();            // Zusätzliche Notizen
            $table->timestamps();

            // Ensure unique combination
            $table->unique(['security_event_id', 'employee_id'], 'sec_event_person_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('security_event_involved_persons');
    }
};
