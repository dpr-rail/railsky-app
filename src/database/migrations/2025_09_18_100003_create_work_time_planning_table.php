<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Schichtmodelle
        Schema::create('shift_models', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->integer('break_minutes')->default(0);
            $table->decimal('hours', 5, 2);
            $table->enum('type', ['early', 'late', 'night', 'split', 'flexible']);
            $table->json('weekdays')->nullable(); // applicable weekdays
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'type']);
        });

        // Dienstpläne
        Schema::create('duty_rosters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->foreignId('operating_unit_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->date('valid_from');
            $table->date('valid_to');
            $table->enum('status', ['draft', 'published', 'approved', 'archived']);
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['operating_unit_id', 'valid_from', 'valid_to']);
        });

        // Dienstplan-Einträge
        Schema::create('duty_roster_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('duty_roster_id')->constrained()->onDelete('cascade');
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->foreignId('shift_model_id')->nullable()->constrained()->onDelete('set null');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->decimal('planned_hours', 5, 2);
            $table->string('position')->nullable();
            $table->string('location')->nullable();
            $table->enum('status', ['scheduled', 'confirmed', 'started', 'completed', 'cancelled']);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['duty_roster_id', 'date']);
            $table->index(['employee_id', 'date']);
            $table->unique(['duty_roster_id', 'employee_id', 'date', 'start_time']);
        });

        // Arbeitszeiterfassung
        Schema::create('time_trackings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->foreignId('duty_roster_entry_id')->nullable()->constrained()->onDelete('set null');
            $table->date('work_date');
            $table->dateTime('check_in');
            $table->dateTime('check_out')->nullable();
            $table->integer('break_minutes')->default(0);
            $table->decimal('worked_hours', 5, 2)->nullable();
            $table->decimal('overtime_hours', 5, 2)->default(0);
            $table->enum('type', ['regular', 'overtime', 'on_call', 'training', 'travel', 'sick', 'vacation']);
            $table->string('project')->nullable();
            $table->string('cost_center')->nullable();
            $table->text('activities')->nullable();
            $table->enum('status', ['in_progress', 'completed', 'approved', 'rejected']);
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'work_date']);
            $table->index(['employee_id', 'status']);
            $table->index('duty_roster_entry_id');
        });

        // Abwesenheiten
        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->enum('type', [
                'vacation',
                'sick',
                'sick_child',
                'special_leave',
                'unpaid_leave',
                'maternity',
                'paternity',
                'training',
                'business_trip',
                'home_office',
            ]);
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('half_day_start')->default(false);
            $table->boolean('half_day_end')->default(false);
            $table->decimal('days', 5, 2);
            $table->text('reason')->nullable();
            $table->string('certificate_number')->nullable();
            $table->string('document_path')->nullable();
            $table->enum('status', ['requested', 'approved', 'rejected', 'cancelled']);
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'status']);
            $table->index(['start_date', 'end_date']);
        });

        // Urlaubsanspruch
        Schema::create('vacation_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->year('year');
            $table->integer('entitled_days');
            $table->integer('extra_days')->default(0); // Sonderurlaub, Übertrag
            $table->decimal('taken_days', 5, 2)->default(0);
            $table->decimal('planned_days', 5, 2)->default(0);
            $table->decimal('remaining_days', 5, 2);
            $table->date('carry_over_deadline')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'year']);
            $table->index('year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacation_entitlements');
        Schema::dropIfExists('absences');
        Schema::dropIfExists('time_trackings');
        Schema::dropIfExists('duty_roster_entries');
        Schema::dropIfExists('duty_rosters');
        Schema::dropIfExists('shift_models');
    }
};
