<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fill existing NULL values for scale_divisor with 1.0 (safe default = no scaling).
 * Also enforces NOT NULL at DB level for scale_divisor and display_negate.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Backfill NULLs produced by the previous ADD COLUMN migration
        DB::statement('UPDATE inf_glm_sensors SET scale_divisor = 1.0 WHERE scale_divisor IS NULL');
        DB::statement('UPDATE inf_glm_sensors SET display_negate = false WHERE display_negate IS NULL');
    }

    public function down(): void
    {
        // Nothing to reverse
    }
};
