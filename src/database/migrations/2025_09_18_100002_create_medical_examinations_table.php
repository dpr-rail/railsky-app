<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Medizinische Untersuchungen
        Schema::create('medical_examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->enum('examination_type', [
                'g25', // Fahr-, Steuer- und Überwachungstätigkeiten
                'g37', // Bildschirmarbeitsplätze
                'g41', // Arbeiten mit Absturzgefahr
                'g20', // Lärm
                'g24', // Hauterkrankungen
                'g35', // Arbeitsaufenthalt im Ausland
                'g42', // Infektionsgefährdung
                'psycho', // Psychologische Eignungsuntersuchung
                'drug_test', // Drogentest
                'alcohol_test', // Alkoholtest
                'general', // Allgemeine Untersuchung
            ]);
            $table->date('examination_date');
            $table->date('next_examination_date');
            $table->enum('result', ['fit', 'fit_with_restrictions', 'temporarily_unfit', 'unfit']);
            $table->text('restrictions')->nullable();
            $table->string('examining_doctor');
            $table->string('certificate_number')->nullable();
            $table->string('document_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'examination_type']);
            $table->index('next_examination_date');
        });

        // Arbeitsunfälle
        Schema::create('work_accidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->dateTime('accident_date');
            $table->string('location');
            $table->text('description');
            $table->enum('severity', ['minor', 'moderate', 'severe', 'fatal']);
            $table->boolean('reported_to_authorities')->default(false);
            $table->date('report_date')->nullable();
            $table->string('report_number')->nullable();
            $table->integer('days_lost')->default(0);
            $table->date('return_to_work_date')->nullable();
            $table->json('witnesses')->nullable();
            $table->text('measures_taken')->nullable();
            $table->text('prevention_measures')->nullable();
            $table->string('document_path')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'accident_date']);
            $table->index('severity');
        });

        // Sicherheitsunterweisungen
        Schema::create('safety_instructions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->text('description');
            $table->enum('type', ['general', 'workplace', 'equipment', 'hazardous', 'emergency']);
            $table->integer('validity_months');
            $table->boolean('is_mandatory')->default(true);
            $table->json('target_groups')->nullable(); // employee types/departments
            $table->string('document_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'type']);
        });

        // Durchgeführte Unterweisungen
        Schema::create('employee_safety_instructions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->foreignId('safety_instruction_id')->constrained()->onDelete('cascade');
            $table->date('instruction_date');
            $table->date('next_instruction_date');
            $table->string('instructor_name');
            $table->enum('format', ['in_person', 'online', 'written', 'practical']);
            $table->boolean('passed')->default(true);
            $table->text('notes')->nullable();
            $table->string('certificate_path')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'next_instruction_date']);
            $table->unique(['employee_id', 'safety_instruction_id', 'instruction_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_safety_instructions');
        Schema::dropIfExists('safety_instructions');
        Schema::dropIfExists('work_accidents');
        Schema::dropIfExists('medical_examinations');
    }
};
