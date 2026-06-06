<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit log table — immutable (INSERT only, no UPDATE/DELETE).
 * Stores all CRUD operations for DSGVO/GDPR compliance.
 * Retention per tenant configurable (default 90 days, max 730 days).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('user_email')->nullable();
            $table->string('user_name')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();

            $table->string('event');          // created, updated, deleted, restored, login, logout, etc.
            $table->string('auditable_type'); // Model class name
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->string('auditable_label')->nullable(); // Human-readable identifier of the record

            $table->json('old_values')->nullable(); // Before state
            $table->json('new_values')->nullable(); // After state
            $table->json('changed_fields')->nullable(); // Only changed field names

            $table->string('tags')->nullable(); // e.g. 'personnel,employee'
            $table->string('url')->nullable();
            $table->string('http_method', 10)->nullable();

            $table->timestamp('created_at')->useCurrent();
            // No updated_at — this table is INSERT-only

            $table->index(['auditable_type', 'auditable_id']);
            $table->index(['tenant_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index('event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
