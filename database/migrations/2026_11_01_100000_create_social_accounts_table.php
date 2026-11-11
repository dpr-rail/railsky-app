<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 30)->comment('SSO provider key, currently always "oidc"');
            $table->string('provider_user_id')->comment('Subject identifier (sub) at the identity provider');
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_user_id']);
            $table->unique(['user_id', 'provider']);
        });

        // Table comment (area: system / authentication)
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            \DB::statement("COMMENT ON TABLE social_accounts IS 'Area: System. Links local users to their SSO (OIDC) identity.'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('social_accounts');
    }
};
