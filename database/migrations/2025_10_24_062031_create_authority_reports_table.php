<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('authority_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');

            // Optional relationships depending on report type
            $table->foreignId('additional_certificate_id')->nullable()->constrained('additional_certificates')->onDelete('set null');
            $table->foreignId('employee_function_assignment_id')->nullable()->constrained('employee_function_assignments')->onDelete('set null');
            $table->foreignId('employee_monitoring_event_execution_id')->nullable()->constrained('employee_monitoring_event_executions')->onDelete('set null');

            // Report metadata
            $table->string('report_type', 50); // employment_start, employment_end, competence_check, informal_correspondence
            $table->string('status', 50)->default('draft'); // draft, pending_review, queued, sent, failed

            // Email threading for informal correspondence
            $table->string('thread_id', 255)->nullable()->index();
            $table->foreignId('parent_id')->nullable()->constrained('authority_reports')->onDelete('set null');
            $table->string('direction', 20)->default('outgoing'); // outgoing, incoming

            // Content
            $table->text('subject')->nullable();
            $table->text('body')->nullable();
            $table->string('pdf_path', 500)->nullable();
            $table->foreignId('signature_user_id')->nullable()->constrained('users')->onDelete('set null');

            // Timeline data for informal correspondence (JSON array of event references)
            $table->json('timeline_data')->nullable();

            // Attachments (JSON array: [{filename, path, size, mime_type}])
            $table->json('attachments')->nullable();

            // Sending metadata
            $table->string('email_to', 255)->nullable();
            $table->string('email_from', 255)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('sent_by_user_id')->nullable()->constrained('users')->onDelete('set null');

            // Error handling and retry logic
            $table->text('error_message')->nullable();
            $table->integer('retry_count')->default(0);
            $table->timestamp('last_retry_at')->nullable();

            // Editable notes for review phase
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Indexes for performance
            $table->index('employee_id');
            $table->index('status');
            $table->index(['report_type', 'status']);
            $table->index('sent_at');

            $table->comment('Authority reports for railway personnel management (employment notifications and correspondence)');
        });

        // Add check constraints (Skip for SQLite during testing)
        if (config('database.default') !== 'sqlite') {
            DB::statement("ALTER TABLE authority_reports ADD CONSTRAINT authority_reports_report_type_check CHECK (report_type IN ('employment_start', 'employment_end', 'competence_check', 'informal_correspondence'))");
            DB::statement("ALTER TABLE authority_reports ADD CONSTRAINT authority_reports_status_check CHECK (status IN ('draft', 'pending_review', 'queued', 'sent', 'failed'))");
            DB::statement("ALTER TABLE authority_reports ADD CONSTRAINT authority_reports_direction_check CHECK (direction IN ('outgoing', 'incoming'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('authority_reports');
    }
};
