<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables and whether they have a `description` column that also needs
     * a `description_de` counterpart. inf_vehicle_types has no description
     * column (it has `notes` instead), so it's excluded from that part.
     */
    private array $tables = [
        'inf_vehicle_types' => false,
        'inf_inspection_cycles' => true,
        'inf_inspection_events' => true,
        'inf_inspection_checklists' => true,
        'inf_inspection_checklist_items' => true,
    ];

    public function up(): void
    {
        foreach ($this->tables as $table => $hasDescription) {
            Schema::table($table, function (Blueprint $blueprint) use ($hasDescription) {
                $blueprint->string('name_de')->nullable()->after('name');

                if ($hasDescription) {
                    $blueprint->text('description_de')->nullable()->after('description');
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table => $hasDescription) {
            Schema::table($table, function (Blueprint $blueprint) use ($hasDescription) {
                $blueprint->dropColumn('name_de');

                if ($hasDescription) {
                    $blueprint->dropColumn('description_de');
                }
            });
        }
    }
};
