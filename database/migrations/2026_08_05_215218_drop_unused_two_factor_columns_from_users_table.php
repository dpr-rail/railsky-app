<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * These columns (added 2025-10-23) belonged to a Fortify-style two-factor design
     * (encrypted secret + recovery codes) that was never wired up to any controller,
     * middleware, or UI. The actual, live 2FA implementation (setup page, login
     * middleware, API login) uses the separate google2fa_secret/google2fa_enabled
     * columns from the 2025-09-17 tenancy migration instead. Dropping the unused
     * pair to remove the duplicate/dead data model.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->nullable()->after('password');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
        });
    }
};
