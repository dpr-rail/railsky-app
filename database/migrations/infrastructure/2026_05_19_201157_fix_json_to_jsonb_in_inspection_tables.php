<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * PostgreSQL's json type has no equality operator, causing DISTINCT to fail
     * on BelongsToMany joins. jsonb has an equality operator and is also faster.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        DB::statement('ALTER TABLE inf_inspection_events ALTER COLUMN evaluation_criteria TYPE jsonb USING evaluation_criteria::jsonb');
        DB::statement('ALTER TABLE inf_inspection_events ALTER COLUMN required_documentation TYPE jsonb USING required_documentation::jsonb');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        DB::statement('ALTER TABLE inf_inspection_events ALTER COLUMN evaluation_criteria TYPE json USING evaluation_criteria::json');
        DB::statement('ALTER TABLE inf_inspection_events ALTER COLUMN required_documentation TYPE json USING required_documentation::json');
    }
};
