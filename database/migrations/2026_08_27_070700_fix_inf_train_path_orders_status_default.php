<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The inf_train_path_orders.status column default was 'draft' — a status
 * InfTrainPathOrder never defines (its only valid values are open, offered,
 * confirmed, partially_confirmed, rejected, cancelled; 'draft' is only a
 * valid InfTrainPath/Trasse status). Every order created without an explicit
 * status therefore ended up stuck: not blocked by the "locked order" check
 * (which only excludes confirmed/rejected/cancelled) but also excluded from
 * the train-path Create form's order_id Select options (which only allows
 * open/offered/partially_confirmed) — so "der gewählte Wert für Bestellung
 * ist ungültig" on save, with no way to fix it from the UI.
 */
return new class extends Migration
{
    public function up(): void
    {
        // SQLite (test DB) cannot alter column defaults; PostgreSQL only.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE inf_train_path_orders ALTER COLUMN status SET DEFAULT 'open'");
        }

        // Repair existing rows already stuck with the bogus default.
        DB::table('inf_train_path_orders')
            ->where('status', 'draft')
            ->update(['status' => 'open']);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE inf_train_path_orders ALTER COLUMN status SET DEFAULT 'draft'");
        }
    }
};
