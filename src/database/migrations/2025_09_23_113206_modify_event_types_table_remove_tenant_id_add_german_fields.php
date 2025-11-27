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
        // Skip for SQLite (testing environment)
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('event_types', function (Blueprint $table) {
            // Remove tenant_id and related index/foreign key
            $table->dropForeign(['tenant_id']);
            $table->dropIndex(['tenant_id', 'is_active']);
            $table->dropColumn('tenant_id');

            // Add German translation fields
            $table->string('name_de')->nullable()->after('name');
            $table->text('description_de')->nullable()->after('description');

            // Add category field to distinguish between A, B, C
            $table->string('category', 1)->nullable()->after('code');

            // Add broader field for hierarchical relationships
            $table->string('broader')->nullable()->after('category');

            // Add original CSV id for reference
            $table->string('csv_id')->nullable()->after('broader');

            // Update existing fields to match CSV structure better
            $table->text('description')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('event_types', function (Blueprint $table) {
            // Remove new fields
            $table->dropColumn(['name_de', 'description_de', 'category', 'broader', 'csv_id']);

            // Add back tenant_id
            $table->unsignedBigInteger('tenant_id')->after('id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->index(['tenant_id', 'is_active']);
        });
    }
};
