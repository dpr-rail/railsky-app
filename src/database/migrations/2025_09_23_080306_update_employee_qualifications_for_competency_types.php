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
        Schema::table('employee_qualifications', function (Blueprint $table) {
            // Drop the old foreign key constraint if it exists
            $table->dropForeign(['qualification_type_id']);

            // Rename the column
            $table->renameColumn('qualification_type_id', 'competency_type_id');
        });

        // Add the new foreign key constraint in a separate statement
        Schema::table('employee_qualifications', function (Blueprint $table) {
            $table->foreign('competency_type_id')->references('id')->on('competency_types')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_qualifications', function (Blueprint $table) {
            // Drop the new foreign key constraint
            $table->dropForeign(['competency_type_id']);

            // Rename the column back
            $table->renameColumn('competency_type_id', 'qualification_type_id');
        });

        // Add the old foreign key constraint back
        Schema::table('employee_qualifications', function (Blueprint $table) {
            $table->foreign('qualification_type_id')->references('id')->on('qualification_types')->onDelete('cascade');
        });
    }
};
