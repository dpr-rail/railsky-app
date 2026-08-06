<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds Reservail synchronisation reference fields.
 *
 * Reservail is a PHP/MySQL webshop where EVU customers order train paths.
 * These fields link Railsky records to their Reservail counterparts so the
 * bidirectional sync service can resolve entities without manual mapping.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inf_railway_operators', function (Blueprint $table) {
            $table->unsignedInteger('reservail_company_id')->nullable()->unique()->after('is_active');
        });

        Schema::table('inf_lines', function (Blueprint $table) {
            $table->unsignedInteger('reservail_route_id')->nullable()->unique()->after('is_active');
        });

        Schema::table('inf_elements', function (Blueprint $table) {
            $table->unsignedInteger('reservail_location_id')->nullable()->unique()->after('allows_overtaking');
        });

        Schema::table('inf_train_path_orders', function (Blueprint $table) {
            $table->unsignedInteger('reservail_order_id')->nullable()->index()->after('notes');
            $table->boolean('reservail_source')->default(false)->after('reservail_order_id');
            $table->boolean('reservail_no_offer')->default(false)->after('reservail_source');
        });

        Schema::create('inf_train_path_order_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inf_train_path_order_id')
                ->constrained('inf_train_path_orders')
                ->cascadeOnDelete();
            $table->string('filename');
            $table->string('original_name');
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('reservail_filename')->nullable();
            $table->string('direction')->default('from_reservail'); // from_reservail | to_reservail
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inf_train_path_order_documents');

        Schema::table('inf_train_path_orders', function (Blueprint $table) {
            $table->dropColumn(['reservail_order_id', 'reservail_source', 'reservail_no_offer']);
        });

        Schema::table('inf_elements', function (Blueprint $table) {
            $table->dropColumn('reservail_location_id');
        });

        Schema::table('inf_lines', function (Blueprint $table) {
            $table->dropColumn('reservail_route_id');
        });

        Schema::table('inf_railway_operators', function (Blueprint $table) {
            $table->dropColumn('reservail_company_id');
        });
    }
};
