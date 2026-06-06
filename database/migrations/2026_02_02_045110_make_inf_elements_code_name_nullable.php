<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('inf_elements', function (Blueprint $table) {
            $table->string('code', 100)->nullable()->change();
            $table->string('name', 255)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inf_elements', function (Blueprint $table) {
            $table->string('code', 100)->nullable(false)->change();
            $table->string('name', 255)->nullable(false)->change();
        });
    }
};
