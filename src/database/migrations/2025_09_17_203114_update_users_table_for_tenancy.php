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
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->constrained()->onDelete('cascade');
            $table->enum('user_type', ['super_admin', 'tenant_admin', 'user'])->default('user');
            $table->boolean('is_active')->default(true);
            $table->string('google2fa_secret')->nullable();
            $table->boolean('google2fa_enabled')->default(false);
            $table->timestamp('last_login_at')->nullable();
            $table->string('timezone')->default('Europe/Berlin');
            $table->string('locale', 2)->default('de');
            $table->string('avatar')->nullable();
            $table->json('preferences')->nullable();

            $table->index(['tenant_id', 'user_type']);
            $table->index(['is_active', 'tenant_id']);
        });
    }

    public function down(): void
    {
        // Skip for SQLite (testing environment)
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropColumn([
                'tenant_id',
                'user_type',
                'is_active',
                'google2fa_secret',
                'google2fa_enabled',
                'last_login_at',
                'timezone',
                'locale',
                'avatar',
                'preferences',
            ]);
        });
    }
};
