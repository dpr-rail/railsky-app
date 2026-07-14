<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * laravel/cashier (Stripe billing) was removed from the app in the
 * open-source single-tenant pivot — no subscriptions, no Stripe. These
 * columns were added by Cashier's own migration and never got cleaned up.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'stripe_id')) {
                // SQLite's native DROP COLUMN errors on indexes that still
                // reference the column (Postgres cascades automatically).
                if (Schema::getConnection()->getDriverName() === 'sqlite') {
                    foreach (DB::select('PRAGMA index_list("users")') as $index) {
                        $cols = collect(DB::select('PRAGMA index_info("'.$index->name.'")'))->pluck('name');
                        if ($cols->contains('stripe_id')) {
                            DB::statement('DROP INDEX "'.$index->name.'"');
                        }
                    }
                }
                $table->dropColumn('stripe_id');
            }

            foreach (['pm_type', 'pm_last_four', 'trial_ends_at'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('stripe_id')->nullable()->index();
            $table->string('pm_type')->nullable();
            $table->string('pm_last_four', 4)->nullable();
            $table->timestamp('trial_ends_at')->nullable();
        });
    }
};
