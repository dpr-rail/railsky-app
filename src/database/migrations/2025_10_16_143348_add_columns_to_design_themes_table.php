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
        Schema::table('design_themes', function (Blueprint $table) {
            $table->string('name')->after('id');
            $table->text('description')->nullable()->after('name');
            $table->string('theme_type', 50)->default('light')->after('description'); // light, dark, auto
            $table->string('primary_color', 7)->nullable()->after('theme_type');
            $table->string('secondary_color', 7)->nullable()->after('primary_color');
            $table->string('accent_color', 7)->nullable()->after('secondary_color');
            $table->string('background_color', 7)->nullable()->after('accent_color');
            $table->string('text_color', 7)->nullable()->after('background_color');
            $table->string('sidebar_color', 7)->nullable()->after('text_color');
            $table->string('header_color', 7)->nullable()->after('sidebar_color');
            $table->string('logo_path')->nullable()->after('header_color');
            $table->string('favicon_path')->nullable()->after('logo_path');
            $table->text('custom_css')->nullable()->after('favicon_path');
            $table->boolean('is_active')->default(true)->after('custom_css');
            $table->boolean('is_default')->default(false)->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Skip for SQLite (testing environment)
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('design_themes', function (Blueprint $table) {
            $table->dropColumn([
                'name',
                'description',
                'theme_type',
                'primary_color',
                'secondary_color',
                'accent_color',
                'background_color',
                'text_color',
                'sidebar_color',
                'header_color',
                'logo_path',
                'favicon_path',
                'custom_css',
                'is_active',
                'is_default',
            ]);
        });
    }
};
