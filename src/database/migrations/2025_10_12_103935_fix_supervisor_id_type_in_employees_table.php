<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            // Use raw SQL to convert VARCHAR to BIGINT with USING clause for PostgreSQL
            DB::statement('ALTER TABLE employees ALTER COLUMN supervisor_id TYPE BIGINT USING supervisor_id::BIGINT');
        } else {
            // For other databases, just change the type.
            // This requires doctrine/dbal for SQLite.
            Schema::table('employees', function (Blueprint $table) {
                $table->unsignedBigInteger('supervisor_id')->nullable()->change();
            });
        }

        // Add foreign key constraint
        Schema::table('employees', function (Blueprint $table) {
            $table->foreign('supervisor_id')
                ->references('id')
                ->on('employees')
                ->onDelete('set null');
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

        Schema::table('employees', function (Blueprint $table) {
            // Drop foreign key constraint
            $table->dropForeign(['supervisor_id']);

            // Revert to VARCHAR
            $table->string('supervisor_id')->nullable()->change();
        });
    }
};
