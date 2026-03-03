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
        // User-Line Assignments (access control)
        Schema::create('inf_user_line_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('line_id');
            $table->string('role', 50)->default('viewer'); // admin, inspector, editor, viewer
            $table->timestamp('assigned_at')->useCurrent();
            $table->unsignedBigInteger('assigned_by_id')->nullable();
            $table->timestamps();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();

            $table->foreign('line_id')
                ->references('id')
                ->on('inf_lines')
                ->cascadeOnDelete();

            $table->foreign('assigned_by_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->unique(['user_id', 'line_id']);
            $table->index('line_id');
            $table->comment('User access assignments to infrastructure lines (Infrastructure)');
        });

        // Speed Restrictions / Temporary Restrictions (La - Langsamfahrstellen)
        Schema::create('inf_speed_restrictions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('line_id');
            $table->unsignedBigInteger('element_id')->nullable(); // Optional reference to element
            $table->string('code', 50)->nullable(); // La number
            $table->string('direction', 20)->default('both'); // ascending, descending, both
            $table->decimal('km_from', 10, 3);
            $table->decimal('km_to', 10, 3);
            $table->integer('speed_kmh')->nullable(); // Speed limit in km/h (null = no speed restriction, just info)
            $table->string('restriction_type', 50)->default('speed'); // speed, information, warning
            $table->text('description')->nullable();
            $table->text('reason')->nullable();
            $table->string('icon_code', 50)->nullable(); // Reference to icon
            $table->string('status', 50)->default('draft'); // draft, pending_approval, approved, active, lifted
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->unsignedBigInteger('created_by_id')->nullable();
            $table->unsignedBigInteger('approved_by_id')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('lifted_by_id')->nullable();
            $table->timestamp('lifted_at')->nullable();
            $table->text('lift_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('line_id')
                ->references('id')
                ->on('inf_lines')
                ->cascadeOnDelete();

            $table->foreign('element_id')
                ->references('id')
                ->on('inf_elements')
                ->nullOnDelete();

            $table->foreign('created_by_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('approved_by_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('lifted_by_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->index(['line_id', 'direction']);
            $table->index('status');
            $table->index(['km_from', 'km_to']);
            $table->comment('Speed restrictions and temporary notices - La Verzeichnis (Infrastructure)');
        });

        // La Icons (SVG/Base64 icons from XML import)
        Schema::create('inf_restriction_icons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50);
            $table->string('name_de', 255);
            $table->string('name_en', 255)->nullable();
            $table->text('svg_content')->nullable(); // SVG markup
            $table->text('base64_image')->nullable(); // Base64 encoded image
            $table->string('category', 50)->nullable(); // speed, warning, information
            $table->boolean('is_system_icon')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique('code');
            $table->comment('Icons for speed restrictions and warnings (Infrastructure)');
        });

        // VzG Versions (Speed Chart versions)
        Schema::create('inf_speed_chart_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('line_id');
            $table->string('direction', 20); // ascending, descending
            $table->string('version_code', 50);
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->string('status', 50)->default('draft'); // draft, active, archived
            $table->jsonb('generated_data')->nullable(); // Cached VzG data
            $table->timestamp('generated_at')->nullable();
            $table->unsignedBigInteger('generated_by_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('line_id')
                ->references('id')
                ->on('inf_lines')
                ->cascadeOnDelete();

            $table->foreign('generated_by_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->unique(['line_id', 'direction', 'version_code']);
            $table->index(['status', 'valid_from']);
            $table->comment('Speed chart (VzG) versions per line and direction (Infrastructure)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inf_speed_chart_versions');
        Schema::dropIfExists('inf_restriction_icons');
        Schema::dropIfExists('inf_speed_restrictions');
        Schema::dropIfExists('inf_user_line_assignments');
    }
};
