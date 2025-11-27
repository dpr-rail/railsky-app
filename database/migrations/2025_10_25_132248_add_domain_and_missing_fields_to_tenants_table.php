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
        Schema::table('tenants', function (Blueprint $table) {
            // Add domain field for custom domain support (tenant.railsky.app or custom domain)
            $table->string('domain')->nullable()->unique()->after('slug');

            // Add data field for flexible JSON storage (additional tenant metadata)
            $table->json('data')->nullable()->after('design_theme_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'domain',
                'data',
            ]);
        });
    }
};
