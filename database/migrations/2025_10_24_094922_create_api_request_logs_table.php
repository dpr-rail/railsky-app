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
        Schema::create('api_request_logs', function (Blueprint $table) {
            $table->id();
            // No tenant_id needed - this table is in tenant database
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('api_key_id')->nullable();
            $table->string('method', 10);
            $table->string('endpoint', 255);
            $table->string('ip_address', 45);
            $table->integer('status_code');
            $table->integer('response_time_ms')->nullable(); // Response time in milliseconds
            $table->text('user_agent')->nullable();
            $table->text('request_payload')->nullable(); // JSON
            $table->text('response_payload')->nullable(); // JSON
            $table->text('error_message')->nullable();
            $table->timestamp('created_at');

            $table->index('user_id');
            $table->index('api_key_id');
            $table->index('created_at');
            $table->index('status_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_request_logs');
    }
};
