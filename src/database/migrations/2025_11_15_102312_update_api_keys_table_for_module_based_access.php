<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Skip if the table already has the new columns (migration 2025_11_15_102011 ran first)
        if (Schema::hasColumn('api_keys', 'key_hash')) {
            return;
        }

        Schema::table('api_keys', function (Blueprint $table) {
            // Add new columns for module-based API access control
            $table->foreignId('created_by_user_id')->nullable()->after('tenant_id')->constrained('users')->nullOnDelete();

            // Replace 'key' with 'key_hash' (more explicit naming)
            $table->string('key_hash')->unique()->after('name');
            $table->string('key_prefix', 12)->index()->after('key_hash')->comment('First 12 chars for display/search');

            // Replace 'scopes' with 'allowed_modules' and 'permissions'
            $table->json('allowed_modules')->after('key_prefix')->comment('Module codes: ["personnel_management", "infrastructure_management"]');
            $table->json('permissions')->nullable()->after('allowed_modules')->comment('API permissions: ["read", "write", "delete"]');

            // Add IP whitelist and rate limiting
            $table->json('ip_whitelist')->nullable()->after('permissions')->comment('Allowed IP addresses/ranges');
            $table->integer('rate_limit')->default(1000)->after('ip_whitelist')->comment('Requests per hour');

            // Add notes and soft deletes
            $table->text('notes')->nullable()->after('is_active');
            $table->softDeletes()->after('updated_at');
        });

        // Migrate existing data from 'key' to 'key_hash' and 'scopes' to 'allowed_modules'
        DB::statement("
            UPDATE api_keys
            SET
                key_hash = key,
                key_prefix = SUBSTRING(key, 1, 12),
                allowed_modules = CASE
                    WHEN scopes IS NOT NULL AND scopes != '' THEN scopes::json
                    ELSE '[]'::json
                END,
                permissions = '[\"read\", \"write\"]'::json
        ");

        // Drop old columns
        Schema::table('api_keys', function (Blueprint $table) {
            $table->dropColumn(['key', 'scopes']);
        });

        // Add indexes for better performance
        Schema::table('api_keys', function (Blueprint $table) {
            $table->index(['tenant_id', 'is_active']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            // Re-add old columns
            $table->string('key')->after('name');
            $table->json('scopes')->nullable()->after('key');

            // Drop new columns
            $table->dropForeign(['created_by_user_id']);
            $table->dropColumn([
                'created_by_user_id',
                'key_hash',
                'key_prefix',
                'allowed_modules',
                'permissions',
                'ip_whitelist',
                'rate_limit',
                'notes',
                'deleted_at',
            ]);

            // Drop indexes
            $table->dropIndex(['tenant_id', 'is_active']);
            $table->dropIndex(['expires_at']);
        });
    }
};
