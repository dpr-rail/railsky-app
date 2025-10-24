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

        Schema::table('tenants', function (Blueprint $table) {
            $table->string('default_nationality_code', 10)->nullable()->after('logo');
            $table->foreign('default_nationality_code')
                  ->references('code')
                  ->on('nationalities')
                  ->onDelete('set null');
        });

        // Set default to 'DE' (German) for existing tenants
        DB::table('tenants')->update(['default_nationality_code' => 'DE']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropForeign(['default_nationality_code']);
            $table->dropColumn('default_nationality_code');
        });
    }
};
