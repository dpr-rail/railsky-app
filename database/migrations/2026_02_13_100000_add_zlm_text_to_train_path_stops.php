<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inf_train_path_stops')) {
            return;
        }
        Schema::table('inf_train_path_stops', function (Blueprint $table) {
            $table->string('zlm_text', 200)->nullable()->after('zuglaufmeldung_type_id')
                ->comment('Free-text ZLM entry; allows adding crossing train numbers etc.');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('inf_train_path_stops')) {
            return;
        }
        Schema::table('inf_train_path_stops', function (Blueprint $table) {
            $table->dropColumn('zlm_text');
        });
    }
};
