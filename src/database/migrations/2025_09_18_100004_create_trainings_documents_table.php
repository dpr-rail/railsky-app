<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Schulungskataloge
        Schema::create('training_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['internal', 'external', 'online', 'practical']);
            $table->enum('category', ['mandatory', 'qualification', 'development', 'safety']);
            $table->integer('duration_hours');
            $table->decimal('cost', 10, 2)->nullable();
            $table->string('provider')->nullable();
            $table->integer('validity_months')->nullable();
            $table->json('prerequisites')->nullable();
            $table->json('target_groups')->nullable();
            $table->integer('max_participants')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'category']);
        });

        // Schulungsteilnahmen
        Schema::create('employee_trainings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->foreignId('training_course_id')->constrained()->onDelete('cascade');
            $table->date('training_date');
            $table->date('expiry_date')->nullable();
            $table->enum('status', ['registered', 'in_progress', 'completed', 'failed', 'cancelled']);
            $table->decimal('score', 5, 2)->nullable();
            $table->boolean('passed')->nullable();
            $table->string('certificate_number')->nullable();
            $table->string('trainer')->nullable();
            $table->string('location')->nullable();
            $table->decimal('cost', 10, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->string('certificate_path')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'status']);
            $table->index('expiry_date');
        });

        // Dokumententypen
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('name_de');
            $table->text('description')->nullable();
            $table->enum('category', ['contract', 'personal', 'qualification', 'medical', 'other']);
            $table->boolean('is_required')->default(false);
            $table->integer('retention_years')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'category']);
        });

        // Mitarbeiter-Dokumente
        Schema::create('employee_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->foreignId('document_type_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_size');
            $table->string('mime_type');
            $table->date('document_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->enum('status', ['valid', 'expired', 'archived']);
            $table->boolean('is_confidential')->default(false);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['employee_id', 'document_type_id']);
            $table->index('expiry_date');
        });

        // Mitarbeiter-Notizen
        Schema::create('employee_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->onDelete('cascade');
            $table->string('subject');
            $table->text('content');
            $table->enum('type', ['general', 'performance', 'disciplinary', 'medical', 'private']);
            $table->enum('visibility', ['public', 'hr_only', 'management_only']);
            $table->boolean('is_confidential')->default(false);
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();

            $table->index(['employee_id', 'type']);
        });

        // Audit-Log für Personalverwaltung
        Schema::create('personnel_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('employee_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->enum('action', ['create', 'update', 'delete', 'view', 'export']);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'action']);
            $table->index(['employee_id', 'action']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personnel_audit_logs');
        Schema::dropIfExists('employee_notes');
        Schema::dropIfExists('employee_documents');
        Schema::dropIfExists('document_types');
        Schema::dropIfExists('employee_trainings');
        Schema::dropIfExists('training_courses');
    }
};
