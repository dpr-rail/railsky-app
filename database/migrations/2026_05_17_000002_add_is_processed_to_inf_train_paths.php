<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inf_train_paths')) {
            return;
        }
        Schema::table('inf_train_paths', function (Blueprint $table) {
            $table->boolean('is_processed')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('inf_train_paths')) {
            return;
        }
        Schema::table('inf_train_paths', function (Blueprint $table) {
            $table->dropColumn('is_processed');
        });
    }
};
