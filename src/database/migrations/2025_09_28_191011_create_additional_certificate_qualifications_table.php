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
        Schema::create('additional_certificate_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('additional_certificate_id')->constrained()->onDelete('cascade');
            $table->foreignId('employee_qualification_id')->constrained()->onDelete('cascade');
            $table->timestamps();

            $table->unique(['additional_certificate_id', 'employee_qualification_id'], 'ac_qual_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('additional_certificate_qualifications');
    }
};
