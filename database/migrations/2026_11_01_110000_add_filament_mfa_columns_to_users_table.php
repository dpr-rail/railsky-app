<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('google2fa_recovery_codes')->nullable()->comment('Encrypted JSON list of MFA recovery codes');
            $table->boolean('has_email_authentication')->default(false)->comment('E-mail one-time code as second factor');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['google2fa_recovery_codes', 'has_email_authentication']);
        });
    }
};
