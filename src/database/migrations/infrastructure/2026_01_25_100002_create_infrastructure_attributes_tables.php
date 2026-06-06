<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Element Type Attribute Definitions
        Schema::create('inf_element_type_attributes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('element_type_id');
            $table->string('attribute_code', 100);
            $table->string('label_de', 255);
            $table->string('label_en', 255)->nullable();
            $table->string('data_type', 50); // string, text, integer, decimal, boolean, date, datetime, enum, reference, file, image
            $table->boolean('is_required')->default(false);
            $table->boolean('is_system_attribute')->default(false); // System attributes cannot be deleted
            $table->boolean('is_railml_attribute')->default(false); // Derived from RailML schema
            $table->string('railml_source', 255)->nullable(); // Original RailML path
            $table->text('default_value')->nullable();
            $table->jsonb('validation_rules')->nullable(); // Laravel validation rules
            $table->jsonb('enum_options')->nullable(); // [{value: 'a', label_de: 'Option A', label_en: 'Option A'}]
            $table->unsignedBigInteger('reference_element_type_id')->nullable(); // For reference data type
            $table->integer('decimal_places')->nullable(); // For decimal data type
            $table->integer('display_order')->default(0);
            $table->boolean('show_in_list')->default(false);
            $table->boolean('show_in_map_popup')->default(false);
            $table->boolean('show_in_vzg')->default(false); // Relevant for VzG generation
            $table->string('group_name', 100)->nullable(); // For grouping in forms
            $table->timestamps();

            $table->foreign('element_type_id')
                ->references('id')
                ->on('inf_element_types')
                ->cascadeOnDelete();

            $table->foreign('reference_element_type_id')
                ->references('id')
                ->on('inf_element_types')
                ->nullOnDelete();

            $table->unique(['element_type_id', 'attribute_code']);
            $table->index('is_railml_attribute');
            $table->comment('Attribute definitions per element type - EAV pattern (Infrastructure)');
        });

        // Element Attribute Values (EAV)
        Schema::create('inf_element_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('element_id');
            $table->unsignedBigInteger('attribute_id');
            $table->text('value_string')->nullable();
            $table->bigInteger('value_integer')->nullable();
            $table->decimal('value_decimal', 20, 6)->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->date('value_date')->nullable();
            $table->timestamp('value_datetime')->nullable();
            $table->unsignedBigInteger('value_reference')->nullable(); // Reference to another element
            $table->jsonb('value_json')->nullable(); // For complex values
            $table->timestamps();

            $table->foreign('element_id')
                ->references('id')
                ->on('inf_elements')
                ->cascadeOnDelete();

            $table->foreign('attribute_id')
                ->references('id')
                ->on('inf_element_type_attributes')
                ->cascadeOnDelete();

            $table->foreign('value_reference')
                ->references('id')
                ->on('inf_elements')
                ->nullOnDelete();

            $table->unique(['element_id', 'attribute_id']);
            $table->index('attribute_id');
            $table->index('value_reference');
            $table->comment('Attribute values for elements - EAV pattern (Infrastructure)');
        });

        // Create functional index on value_string for PostgreSQL (first 255 chars)
        if (\Illuminate\Support\Facades\Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement('CREATE INDEX inf_element_attribute_values_value_string_idx ON inf_element_attribute_values (LEFT(value_string, 255))');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inf_element_attribute_values');
        Schema::dropIfExists('inf_element_type_attributes');
    }
};
