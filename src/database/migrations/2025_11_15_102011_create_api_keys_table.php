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
        // Drop old api_keys table if it exists (replaced by this migration)
        Schema::dropIfExists('api_keys');

        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->constrained('users')->cascadeOnDelete();

            // API Key details
            $table->string('name')->comment('Descriptive name for the API key');
            $table->string('key_hash')->unique()->comment('Hashed API key (bcrypt)');
            $table->string('key_prefix', 8)->index()->comment('First 8 chars of key for identification');

            // Module access control
            $table->json('allowed_modules')->comment('Array of module codes this key can access: ["personnel_management", "infrastructure_management"]');

            // Permissions and restrictions
            $table->json('permissions')->nullable()->comment('Specific API permissions: ["read", "write", "delete"]');
            $table->json('ip_whitelist')->nullable()->comment('Array of allowed IP addresses/ranges');
            $table->integer('rate_limit')->default(1000)->comment('Requests per hour');

            // Status and lifecycle
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            // Audit
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index(['tenant_id', 'is_active']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_keys');
    }
};
