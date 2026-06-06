<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('zlb_books')) {
            Schema::table('zlb_books', function (Blueprint $table) {
                if (Schema::hasIndex('zlb_books', 'zlb_books_tenant_id_index')) {
                    $table->dropIndex(['tenant_id']);
                }
                if (Schema::hasColumn('zlb_books', 'tenant_id')) {
                    $table->dropColumn('tenant_id');
                }
            });
        }

        if (Schema::hasTable('zlb_commands')) {
            Schema::table('zlb_commands', function (Blueprint $table) {
                if (Schema::hasIndex('zlb_commands', 'zlb_commands_tenant_id_status_index')) {
                    $table->dropIndex('zlb_commands_tenant_id_status_index');
                }
                if (Schema::hasIndex('zlb_commands', 'zlb_commands_tenant_id_index')) {
                    $table->dropIndex(['tenant_id']);
                }
                if (Schema::hasColumn('zlb_commands', 'tenant_id')) {
                    $table->dropColumn('tenant_id');
                }
            });
        }

        if (Schema::hasTable('zlb_telephone_books')) {
            Schema::table('zlb_telephone_books', function (Blueprint $table) {
                if (Schema::hasIndex('zlb_telephone_books', 'zlb_telephone_books_tenant_id_index')) {
                    $table->dropIndex(['tenant_id']);
                }
                if (Schema::hasColumn('zlb_telephone_books', 'tenant_id')) {
                    $table->dropColumn('tenant_id');
                }
            });
        }

        if (Schema::hasTable('zlb_station_location_messages')) {
            Schema::table('zlb_station_location_messages', function (Blueprint $table) {
                if (Schema::hasIndex('zlb_station_location_messages', 'zlb_station_location_messages_tenant_id_index')) {
                    $table->dropIndex(['tenant_id']);
                }
                if (Schema::hasColumn('zlb_station_location_messages', 'tenant_id')) {
                    $table->dropColumn('tenant_id');
                }
            });
        }

        if (Schema::hasTable('inf_level_crossings')) {
            Schema::table('inf_level_crossings', function (Blueprint $table) {
                if (Schema::hasIndex('inf_level_crossings', 'inf_level_crossings_tenant_id_inf_line_id_index')) {
                    $table->dropIndex('inf_level_crossings_tenant_id_inf_line_id_index');
                }
                if (Schema::hasIndex('inf_level_crossings', 'inf_level_crossings_tenant_id_is_active_index')) {
                    $table->dropIndex('inf_level_crossings_tenant_id_is_active_index');
                }
                if (Schema::hasColumn('inf_level_crossings', 'tenant_id')) {
                    $table->dropColumn('tenant_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('zlb_books') && ! Schema::hasColumn('zlb_books', 'tenant_id')) {
            Schema::table('zlb_books', function (Blueprint $table) {
                $table->unsignedBigInteger('tenant_id')->nullable()->index()->after('id');
            });
        }

        if (Schema::hasTable('zlb_commands') && ! Schema::hasColumn('zlb_commands', 'tenant_id')) {
            Schema::table('zlb_commands', function (Blueprint $table) {
                $table->unsignedBigInteger('tenant_id')->nullable()->index()->after('id');
            });
        }

        if (Schema::hasTable('zlb_telephone_books') && ! Schema::hasColumn('zlb_telephone_books', 'tenant_id')) {
            Schema::table('zlb_telephone_books', function (Blueprint $table) {
                $table->unsignedBigInteger('tenant_id')->nullable()->index()->after('id');
            });
        }

        if (Schema::hasTable('zlb_station_location_messages') && ! Schema::hasColumn('zlb_station_location_messages', 'tenant_id')) {
            Schema::table('zlb_station_location_messages', function (Blueprint $table) {
                $table->unsignedBigInteger('tenant_id')->nullable()->index()->after('id');
            });
        }

        if (Schema::hasTable('inf_level_crossings') && ! Schema::hasColumn('inf_level_crossings', 'tenant_id')) {
            Schema::table('inf_level_crossings', function (Blueprint $table) {
                $table->unsignedBigInteger('tenant_id')->nullable()->index()->after('id');
            });
        }
    }
};
