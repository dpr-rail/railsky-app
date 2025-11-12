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
            $table->string('resource_group')->nullable()->after('description')
                ->comment('Navigation group for resources belonging to this module/feature');
        });

        // Set resource_group for existing modules
        DB::table('billable_items')
            ->where('code', 'personnel_module')
            ->update(['resource_group' => 'Personalmanagement']);

        DB::table('billable_items')
            ->where('code', 'infrastructure_module')
            ->update(['resource_group' => 'Infrastrukturmanagement']);

        // Features can inherit from their parent module or have their own group
        // For now, we set them to the same as their parent module
        DB::table('billable_items')
            ->whereIn('code', ['api_access', 'training_management', 'exam_organization',
                               'personal_drivermanagement', 'personal_incident', 'personal_monitoring'])
            ->update(['resource_group' => 'Personalmanagement']);

        DB::table('billable_items')
            ->where('code', 'infrastructure_monitorings')
            ->update(['resource_group' => 'Infrastrukturmanagement']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('billable_items', function (Blueprint $table) {
            $table->dropColumn('resource_group');
        });
    }
};
