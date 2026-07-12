<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables and whether they have a `description` column that also needs
     * a `description_de` counterpart. exam_type_sequences has no description.
     */
    private array $tables = [
        'exam_types' => true,
        'exam_type_sequences' => false,
        'training_content_types' => true,
        'professional_experience_types' => true,
        'learning_unit_types' => true,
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
