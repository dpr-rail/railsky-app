<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inf_integration_clients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->comment('External system, e.g. track sensor system');
            $table->string('token_hash', 64)->unique()->comment('SHA-256 of the bearer token');
            $table->string('token_prefix', 12);
            $table->json('abilities')->nullable()->comment('["occupancy:write","occupancy:read"]');
            $table->boolean('is_active')->default(true);
            $table->dateTime('last_used_at')->nullable();
            $table->timestamps();
            $table->comment('Tokens of external systems (e.g. track sensors) pushing data via the API. Infrastructure module.');
        });

        Schema::create('inf_element_occupancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('element_id')->constrained('inf_elements')->cascadeOnDelete();
            $table->string('state', 10)->comment('free | partial | occupied');
            $table->decimal('occupied_length_m', 10, 2)->nullable();
            $table->decimal('occupied_percent', 5, 2)->nullable();
            $table->dateTime('measured_at');
            $table->string('source', 255)->nullable();
            $table->string('external_ref', 255)->nullable();
            $table->json('raw_payload')->nullable();
            $table->foreignId('client_id')->nullable()->constrained('inf_integration_clients')->nullOnDelete();
            $table->timestamps();

            $table->index(['element_id', 'measured_at']);
            $table->comment('History of occupancy reports for tracks and service facilities. Infrastructure module.');
        });

        Schema::table('inf_elements', function (Blueprint $table) {
            $table->string('external_ref', 255)->nullable()->index()->comment('Identifier used by external systems (sensors)');
            $table->string('current_occupancy_state', 10)->nullable();
            $table->decimal('current_occupied_length_m', 10, 2)->nullable();
            $table->decimal('current_occupied_percent', 5, 2)->nullable();
            $table->dateTime('occupancy_updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inf_elements', function (Blueprint $table) {
            $table->dropColumn(['external_ref', 'current_occupancy_state', 'current_occupied_length_m', 'current_occupied_percent', 'occupancy_updated_at']);
        });
        Schema::dropIfExists('inf_element_occupancies');
        Schema::dropIfExists('inf_integration_clients');
    }
};
