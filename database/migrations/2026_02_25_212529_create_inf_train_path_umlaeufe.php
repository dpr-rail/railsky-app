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
        Schema::create('inf_train_path_umlaeufe', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained('inf_lines')->cascadeOnDelete();
            $table->string('name', 100)->nullable(); // Optional, e.g. "Umlauf 1"
            $table->timestamps();
            $table->softDeletes();
            $table->index('line_id');
            $table->comment('Vehicle rotation groups (Umläufe) for train paths. Infrastructure module.');
        });

        Schema::table('inf_train_paths', function (Blueprint $table) {
            $table->foreignId('umlauf_id')
                ->nullable()
                ->after('order_id')
                ->constrained('inf_train_path_umlaeufe')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('inf_train_paths')) {
            return;
        }
        Schema::table('inf_train_paths', function (Blueprint $table) {
            $table->dropForeignIdFor(\App\Models\InfTrainPathUmlauf::class, 'umlauf_id');
            $table->dropColumn('umlauf_id');
        });

        Schema::dropIfExists('inf_train_path_umlaeufe');
    }
};
