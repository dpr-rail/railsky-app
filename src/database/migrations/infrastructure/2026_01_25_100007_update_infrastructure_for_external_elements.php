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
        // Add external reference fields to elements
        Schema::table('inf_elements', function (Blueprint $table) {
            $table->boolean('is_external_reference')->default(false)->after('notes');
            $table->string('external_owner_name', 255)->nullable()->after('is_external_reference');
        });

        // Make line_category nullable (will be moved to element type)
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('inf_lines', function (Blueprint $table) {
                $table->string('line_category', 10)->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inf_elements', function (Blueprint $table) {
            $table->dropColumn(['is_external_reference', 'external_owner_name']);
        });
    }
};
