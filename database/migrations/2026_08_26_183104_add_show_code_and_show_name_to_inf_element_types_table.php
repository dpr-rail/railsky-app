<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_element_types', function (Blueprint $table) {
            $table->boolean('show_code')->default(true)->after('show_in_timetable')
                ->comment('Ob der Element-Code dieses Elementtyps in VzG und Buchfahrplan angezeigt werden soll');
            $table->boolean('show_name')->default(true)->after('show_code')
                ->comment('Ob der Element-Name dieses Elementtyps in VzG und Buchfahrplan angezeigt werden soll');
        });
    }

    public function down(): void
    {
        Schema::table('inf_element_types', function (Blueprint $table) {
            $table->dropColumn(['show_code', 'show_name']);
        });
    }
};
