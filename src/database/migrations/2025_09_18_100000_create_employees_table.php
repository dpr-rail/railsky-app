<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('operating_unit_id')->constrained()->onDelete('cascade');

            // Stammdaten
            $table->string('employee_number')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('title')->nullable();
            $table->date('birth_date');
            $table->string('birth_place')->nullable();
            $table->string('nationality');
            $table->enum('gender', ['male', 'female', 'other']);

            // Kontaktdaten
            $table->string('email');
            $table->string('phone');
            $table->string('mobile')->nullable();
            $table->string('emergency_contact')->nullable();
            $table->string('emergency_phone')->nullable();

            // Adresse
            $table->string('street');
            $table->string('house_number');
            $table->string('postal_code');
            $table->string('city');
            $table->string('country')->default('Germany');

            // Beschäftigung
            $table->date('entry_date');
            $table->date('exit_date')->nullable();
            $table->enum('employment_type', ['full_time', 'part_time', 'mini_job', 'working_student', 'apprentice', 'intern']);
            $table->enum('contract_type', ['permanent', 'temporary', 'freelance']);
            $table->date('contract_end_date')->nullable();
            $table->decimal('weekly_hours', 5, 2);
            $table->integer('vacation_days');
            $table->string('department')->nullable();
            $table->string('position');
            $table->string('supervisor_id')->nullable();

            // Bankdaten
            $table->string('bank_name')->nullable();
            $table->string('iban')->nullable();
            $table->string('bic')->nullable();

            // Sozialversicherung
            $table->string('social_security_number')->nullable();
            $table->string('tax_id')->nullable();
            $table->string('tax_class')->nullable();
            $table->string('health_insurance')->nullable();
            $table->string('pension_insurance_number')->nullable();

            // Status
            $table->enum('status', ['active', 'inactive', 'suspended', 'terminated']);
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'employee_number']);
            $table->index(['tenant_id', 'status']);
            $table->index('operating_unit_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};