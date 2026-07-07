<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['tb_transaction', 'tb_transaction_archive'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                if (! Schema::hasColumn($table, 'offline_client_id')) {
                    $blueprint->char('offline_client_id', 36)->nullable()->after('update_by');
                }
                if (! Schema::hasColumn($table, 'offline_synced_at')) {
                    $blueprint->timestamp('offline_synced_at')->nullable()->after('offline_client_id');
                }
                if (! Schema::hasColumn($table, 'sync_status')) {
                    $blueprint->string('sync_status', 20)->nullable()->after('offline_synced_at');
                }
                if (! Schema::hasColumn($table, 'is_emergency_origin')) {
                    $blueprint->unsignedTinyInteger('is_emergency_origin')->default(0)->after('sync_status');
                }
            });

            if ($table === 'tb_transaction' && Schema::hasColumn($table, 'offline_client_id')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->unique('offline_client_id', 'tb_transaction_offline_client_id_unique');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['tb_transaction', 'tb_transaction_archive'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if ($table === 'tb_transaction' && Schema::hasColumn($table, 'offline_client_id')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->dropUnique('tb_transaction_offline_client_id_unique');
                });
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                foreach (['is_emergency_origin', 'sync_status', 'offline_synced_at', 'offline_client_id'] as $column) {
                    if (Schema::hasColumn($table, $column)) {
                        $blueprint->dropColumn($column);
                    }
                }
            });
        }
    }
};
