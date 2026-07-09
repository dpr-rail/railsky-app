<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Single-row table holding this installation's configuration.
 * Replaces the multi-tenant "tenants" table now that Railsky is a
 * self-hosted, single-organization application (see Tenancy-removal
 * pivot, Phase 3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('Railsky');
            $table->string('contact_name')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->text('address')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('city')->nullable();
            $table->string('country', 2)->default('DE');
            $table->string('timezone')->default('Europe/Berlin');
            $table->string('locale', 2)->default('de');
            $table->json('theme_settings')->nullable();
            $table->string('logo')->nullable();
            $table->string('default_nationality_code')->nullable();
            $table->foreignId('design_theme_id')->nullable()->constrained('design_themes')->nullOnDelete();
            $table->json('timetable_recipients')->nullable();
            $table->json('zlb_sms_settings')->nullable();
            $table->json('trassenflix_settings')->nullable();
            $table->boolean('setup_completed')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
