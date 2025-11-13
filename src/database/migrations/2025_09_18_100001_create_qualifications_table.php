<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Qualifikationstypen
        Schema::create('qualification_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->string('code')->unique();
            $table->string('name');
            $table->string('name_de');
            $table->text('description')->nullable();
            $table->string('category'); // license, certificate, training, permit
            $table->integer('validity_months')->nullable();
            $table->boolean('requires_medical')->default(false);
            $table->boolean('requires_exam')->default(false);
            $table->json('requirements')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'category']);
        });

        // Mitarbeiter-Qualifikationen
        Schema::create('employee_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->foreignId('qualification_type_id')->constrained()->onDelete('cascade');
            $table->string('certificate_number')->nullable();
            $table->date('issue_date');
            $table->date('expiry_date')->nullable();
            $table->string('issuing_authority')->nullable();
            $table->enum('status', ['valid', 'expiring', 'expired', 'suspended', 'revoked']);
            $table->date('last_refresher_date')->nullable();
            $table->date('next_refresher_date')->nullable();
            $table->string('document_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'status']);
            $table->index('expiry_date');
            $table->unique(['employee_id', 'qualification_type_id', 'certificate_number']);
        });

        // Führerscheine
        Schema::create('driving_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->string('license_number');
            $table->json('classes'); // A, B, C, CE, etc.
            $table->date('issue_date');
            $table->date('expiry_date');
            $table->string('issuing_authority');
            $table->boolean('adr_license')->default(false);
            $table->date('adr_expiry_date')->nullable();
            $table->string('document_path')->nullable();
            $table->enum('status', ['valid', 'expiring', 'expired', 'suspended', 'revoked']);
            $table->timestamps();

            $table->index(['employee_id', 'status']);
            $table->index('expiry_date');
        });

        // Sprachkenntnisse
        Schema::create('language_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->string('language');
            $table->enum('level', ['A1', 'A2', 'B1', 'B2', 'C1', 'C2', 'native']);
            $table->string('certificate')->nullable();
            $table->date('certificate_date')->nullable();
            $table->timestamps();

            $table->index('employee_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('language_skills');
        Schema::dropIfExists('driving_licenses');
        Schema::dropIfExists('employee_qualifications');
        Schema::dropIfExists('qualification_types');
    }
};
