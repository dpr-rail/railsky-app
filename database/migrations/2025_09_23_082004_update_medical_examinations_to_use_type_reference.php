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
        Schema::table('medical_examinations', function (Blueprint $table) {
            // Add the new foreign key column
            $table->foreignId('medical_examination_type_id')->nullable()->constrained()->onDelete('cascade');

            // Keep the old examination_type column for now to migrate data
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

        Schema::table('medical_examinations', function (Blueprint $table) {
            // Drop the foreign key constraint and column
            $table->dropForeign(['medical_examination_type_id']);
            $table->dropColumn('medical_examination_type_id');
        });
    }
};
