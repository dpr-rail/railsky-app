<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables and whether they have a `description` column that also needs
     * a `description_de` counterpart, following the existing name_de/
     * description_de inline-column pattern (see event_types migration).
     */
    private array $tables = [
        'employee_functions' => true,
        'event_statuses' => true,
        'severity_levels' => true,
        'monitoring_cycles' => true,
        'medical_examination_types' => true,
        'shift_models' => true,
        'safety_instructions' => true,
        'training_courses' => true,
        'suspension_reasons' => true,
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
