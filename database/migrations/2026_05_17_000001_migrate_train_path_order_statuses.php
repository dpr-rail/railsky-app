<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Merge draft + requested → open
        DB::statement("
            UPDATE inf_train_path_orders
            SET status = 'open'
            WHERE status IN ('draft', 'requested')
        ");

        // New InfTrainPath under open orders: draft → requested
        DB::statement("
            UPDATE inf_train_paths
            SET status = 'requested'
            FROM inf_train_path_orders
            WHERE inf_train_path_orders.id = inf_train_paths.order_id
              AND inf_train_paths.status = 'draft'
              AND inf_train_path_orders.status = 'open'
        ");
    }

    public function down(): void
    {
        DB::statement("
            UPDATE inf_train_path_orders SET status = 'draft' WHERE status = 'open'
        ");
        DB::statement("
            UPDATE inf_train_path_orders SET status = 'draft' WHERE status = 'offered'
        ");
    }
};
