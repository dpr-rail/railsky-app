<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inf_defect_severity_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('label');
            $table->string('color', 30)->default('gray')->comment('Filament color: danger|warning|info|success|gray, or hex #rrggbb');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Default severities
        DB::table('inf_defect_severity_types')->insert([
            ['code' => 'critical', 'label' => 'Kritisch',  'color' => 'danger',  'sort_order' => 10, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'major',    'label' => 'Schwerwiegend', 'color' => 'warning', 'sort_order' => 20, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'minor',    'label' => 'Geringfügig', 'color' => 'info',    'sort_order' => 30, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('inf_defect_severity_types');
    }
};
