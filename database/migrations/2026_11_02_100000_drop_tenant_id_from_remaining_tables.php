<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * The multi-tenant mode is long gone: one installation = one organisation. These
 * columns were never used for scoping any more, so drop them.
 */
return new class extends Migration
{
    private array $tables = ['users', 'employees', 'audit_logs', 'api_keys'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'tenant_id')) {
                continue;
            }

            // Indexes and foreign keys that mention the column have to go first
            // (required on SQLite, harmless on PostgreSQL).
            foreach (Schema::getForeignKeys($table) as $fk) {
                if (in_array('tenant_id', $fk['columns'], true)) {
                    Schema::table($table, fn ($t) => $t->dropForeign($fk['name']));
                }
            }
            foreach (Schema::getIndexes($table) as $index) {
                if (in_array('tenant_id', $index['columns'], true) && ! $index['primary']) {
                    Schema::table($table, fn ($t) => $t->dropIndex($index['name']));
                }
            }

            Schema::table($table, fn ($t) => $t->dropColumn('tenant_id'));
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'tenant_id')) {
                Schema::table($table, fn ($t) => $t->unsignedBigInteger('tenant_id')->nullable());
            }
        }
    }
};
