<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Email log table — records all outgoing emails for audit purposes.
 * Not tenant-scoped via column (per-tenant database architecture).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();

            // What was sent
            $table->string('mailable_type')->nullable();  // e.g. App\Mail\BuchfahrplanMail
            $table->string('subject');
            $table->string('recipient_email');
            $table->string('recipient_name')->nullable();

            // Related model (polymorphic)
            $table->string('related_type')->nullable();  // e.g. App\Models\InfTrainPath
            $table->unsignedBigInteger('related_id')->nullable();
            $table->index(['related_type', 'related_id']);

            // Content info
            $table->text('body_preview')->nullable(); // first 500 chars
            $table->jsonb('attachment_names')->nullable(); // ['Buchfahrplan_12345.pdf']

            // Status
            $table->enum('status', ['sent', 'failed'])->default('sent');
            $table->text('error_message')->nullable();

            // Who sent it
            $table->unsignedBigInteger('sent_by_id')->nullable();
            $table->timestamp('sent_at')->useCurrent();

            $table->timestamps();

            $table->index('sent_at');
            $table->index('status');
            $table->index('recipient_email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
    }
};
