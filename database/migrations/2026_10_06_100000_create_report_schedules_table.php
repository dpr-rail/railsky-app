<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('saved_report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete()->comment('Owner of the schedule');
            $table->string('frequency', 10)->comment('daily, weekly or monthly');
            $table->unsignedTinyInteger('weekday')->nullable()->comment('1 = Monday … 7 = Sunday (weekly)');
            $table->unsignedTinyInteger('day_of_month')->nullable()->comment('1–28 (monthly)');
            $table->string('time_of_day', 5)->comment('HH:MM in the application time zone');
            $table->string('format', 10)->default('pdf')->comment('pdf, xlsx or csv');
            $table->jsonb('recipient_user_ids')->nullable()->comment('Internal users; each receives the report computed with their own permissions');
            $table->jsonb('recipient_roles')->nullable()->comment('Role names; expanded to their active users at send time');
            $table->boolean('is_active')->default(true);
            $table->timestamp('next_run_at')->nullable()->index();
            $table->timestamp('last_run_at')->nullable();
            $table->string('last_status', 20)->nullable()->comment('ok, partial, failed, skipped or paused');
            $table->text('last_message')->nullable();
            $table->unsignedSmallInteger('consecutive_failures')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'next_run_at']);
            $table->comment('Bereich: System (Report-Builder). Zeitplan für den E-Mail-Versand gespeicherter Reports.');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_schedules');
    }
};
