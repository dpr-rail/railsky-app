<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * "tenant_admin" is a leftover from the multi-tenant days. The installation administrator is
 * simply "admin" now: Spatie role name and users.user_type. "super_admin" never had a role and
 * is folded into "admin" as well.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->renameRole('tenant_admin', 'admin');

        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'user_type')) {
            return;
        }

        $this->dropUserTypeConstraint();
        DB::table('users')->whereIn('user_type', ['tenant_admin', 'super_admin'])->update(['user_type' => 'admin']);
        $this->addUserTypeConstraint(['admin', 'user']);

        $this->forgetPermissionCache();
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'user_type')) {
            $this->dropUserTypeConstraint();
            DB::table('users')->where('user_type', 'admin')->update(['user_type' => 'tenant_admin']);
            $this->addUserTypeConstraint(['super_admin', 'tenant_admin', 'user']);
        }
        $this->renameRole('admin', 'tenant_admin');
        $this->forgetPermissionCache();
    }

    private function renameRole(string $from, string $to): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        $old = DB::table('roles')->where('name', $from)->where('guard_name', 'web')->first();
        if (! $old) {
            return;
        }

        $existing = DB::table('roles')->where('name', $to)->where('guard_name', 'web')->first();
        if (! $existing) {
            DB::table('roles')->where('id', $old->id)->update(['name' => $to]);

            return;
        }

        // Both exist: merge the old role into the target one.
        $pk = config('permission.column_names.role_pivot_key') ?? 'role_id';
        foreach (DB::table(config('permission.table_names.model_has_roles', 'model_has_roles'))->where($pk, $old->id)->get() as $row) {
            $exists = DB::table('model_has_roles')->where($pk, $existing->id)
                ->where('model_id', $row->model_id)->where('model_type', $row->model_type)->exists();
            if (! $exists) {
                DB::table('model_has_roles')->where($pk, $old->id)->where('model_id', $row->model_id)
                    ->where('model_type', $row->model_type)->update([$pk => $existing->id]);
            }
        }
        DB::table('model_has_roles')->where($pk, $old->id)->delete();
        foreach (DB::table('role_has_permissions')->where('role_id', $old->id)->pluck('permission_id') as $permissionId) {
            DB::table('role_has_permissions')->updateOrInsert(['role_id' => $existing->id, 'permission_id' => $permissionId], []);
        }
        DB::table('role_has_permissions')->where('role_id', $old->id)->delete();
        DB::table('roles')->where('id', $old->id)->delete();
    }

    // PostgreSQL carries a CHECK constraint on users.user_type; other drivers (SQLite in tests) do not.
    private function dropUserTypeConstraint(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_user_type_check');
        }
    }

    private function addUserTypeConstraint(array $allowed): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            $list = implode(', ', array_map(fn ($v) => "'{$v}'", $allowed));
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_user_type_check CHECK (user_type::text IN ({$list}))");
        }
    }

    private function forgetPermissionCache(): void
    {
        try {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (Throwable) {
            // no cache configured
        }
    }
};
