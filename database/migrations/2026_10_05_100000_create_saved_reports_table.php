<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('dataset')->comment('Dataset key from the report DatasetRegistry, e.g. employee');
            $table->jsonb('definition')->comment('Report definition: rows, columns, values, filters, sort');
            $table->string('chart_type', 30)->default('table');
            $table->string('visibility', 20)->default('private')->comment('private, roles or all');
            $table->jsonb('shared_roles')->nullable()->comment('Role names the report is shared with when visibility = roles');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'visibility']);
            $table->comment('Bereich: System (Report-Builder). Vom Benutzer gespeicherte Grafiken und Pivot-Tabellen.');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_reports');
    }
};
