<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * NOTE: This table should be in the CENTRAL database for multi-tenant setup.
     * If using Stancl/Tenancy, move this migration to database/migrations/central/
     */
    public function up(): void
    {
        Schema::create('onboarding_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('user_id'); // User ID in tenant DB
            $table->string('token')->unique(); // SHA-256 hashed
            $table->timestamp('expires_at');
            $table->boolean('used')->default(false);
            $table->timestamp('used_at')->nullable();
            $table->string('used_by_device_id')->nullable();
            $table->timestamps();

            // Indexes for fast lookups
            $table->index(['token', 'expires_at', 'used']);
            $table->index('tenant_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('onboarding_tokens');
    }
};
