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
        Schema::table('monitoring_event_criteria_results', function (Blueprint $table) {
            // Add criteria type field to support different input types
            $table->string('criteria_type')->default('score')->after('criteria_code')
                ->comment('score, timestamp, checkbox, checkbox_group, select, radio_group, text, select_with_note');

            // Add value fields for different types
            $table->text('text_value')->nullable()->after('additional_data')
                ->comment('For text, select, radio_group types');
            $table->timestamp('timestamp_value')->nullable()->after('text_value')
                ->comment('For timestamp type');
            $table->boolean('boolean_value')->nullable()->after('timestamp_value')
                ->comment('For checkbox type');

            // Rename 'notes' to 'note_value' for consistency with select_with_note
            $table->renameColumn('notes', 'note_value');

            // Make score and max_score nullable since not all criteria types use scoring
            $table->decimal('score', 5, 2)->nullable()->change();
            $table->decimal('max_score', 5, 2)->nullable()->change();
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

        Schema::table('monitoring_event_criteria_results', function (Blueprint $table) {
            $table->renameColumn('note_value', 'notes');
            $table->dropColumn(['criteria_type', 'text_value', 'timestamp_value', 'boolean_value']);
        });
    }
};
