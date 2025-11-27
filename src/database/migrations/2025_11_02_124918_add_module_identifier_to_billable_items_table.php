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
        Schema::table('billable_items', function (Blueprint $table) {
            $table->string('module_identifier')->nullable()->after('code')
                ->comment('Core module identifier (personnel_module, infrastructure_module, etc.) for subscription system');
        });

        // Migrate existing data
        DB::table('billable_items')->where('code', 'personal_management')->update([
            'module_identifier' => 'personnel_module',
        ]);

        DB::table('billable_items')->where('code', 'infrastructure_management')->update([
            'module_identifier' => 'infrastructure_module',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('billable_items', function (Blueprint $table) {
            $table->dropColumn('module_identifier');
        });
    }
};
