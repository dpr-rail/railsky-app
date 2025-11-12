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
        Schema::create('sync_queue', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('user_id');
            $table->string('entity_type', 100); // 'employee', 'monitoring_event', etc.
            $table->unsignedBigInteger('entity_id');
            $table->string('action', 20); // 'created', 'updated', 'deleted'
            $table->timestamp('changed_at');
            $table->boolean('is_processed')->default(false);
            $table->timestamp('processed_at')->nullable();
            $table->text('change_data')->nullable(); // JSON snapshot of changes
            $table->timestamps();

            $table->index('tenant_id');
            $table->index('user_id');
            $table->index(['tenant_id', 'user_id', 'is_processed']);
            $table->index(['entity_type', 'entity_id']);
            $table->index('changed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sync_queue');
    }
};
