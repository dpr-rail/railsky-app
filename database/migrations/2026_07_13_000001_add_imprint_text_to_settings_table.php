<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-installation legal notice (Impressum). Railsky itself is not a fixed
 * public legal entity for each install — the operating organization is
 * responsible for its own legal notice, so this is a free-text field the
 * tenant admin fills in via Settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->text('imprint_text')->nullable()->after('setup_completed');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('imprint_text');
        });
    }
};
