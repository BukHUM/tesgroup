<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_transaction_dtl')) {
            Schema::table('tb_transaction_dtl', function (Blueprint $table) {
                if (! Schema::hasColumn('tb_transaction_dtl', 'latitude')) {
                    $table->string('latitude', 25)->nullable()->after('is_scan');
                }
                if (! Schema::hasColumn('tb_transaction_dtl', 'longitude')) {
                    $table->string('longitude', 25)->nullable()->after('latitude');
                }
            });
        }

        if (Schema::hasTable('tb_transaction_collection_photo')) {
            Schema::table('tb_transaction_collection_photo', function (Blueprint $table) {
                if (! Schema::hasColumn('tb_transaction_collection_photo', 'latitude')) {
                    $table->string('latitude', 25)->nullable()->after('taken_at');
                }
                if (! Schema::hasColumn('tb_transaction_collection_photo', 'longitude')) {
                    $table->string('longitude', 25)->nullable()->after('latitude');
                }
            });
        }

        if (Schema::hasTable('tb_transaction_customer_confirmation')) {
            Schema::table('tb_transaction_customer_confirmation', function (Blueprint $table) {
                if (! Schema::hasColumn('tb_transaction_customer_confirmation', 'pin_ready_latitude')) {
                    $table->string('pin_ready_latitude', 25)->nullable()->after('pin_expires_at');
                }
                if (! Schema::hasColumn('tb_transaction_customer_confirmation', 'pin_ready_longitude')) {
                    $table->string('pin_ready_longitude', 25)->nullable()->after('pin_ready_latitude');
                }
                if (! Schema::hasColumn('tb_transaction_customer_confirmation', 'confirmed_latitude')) {
                    $table->string('confirmed_latitude', 25)->nullable()->after('confirmed_via');
                }
                if (! Schema::hasColumn('tb_transaction_customer_confirmation', 'confirmed_longitude')) {
                    $table->string('confirmed_longitude', 25)->nullable()->after('confirmed_latitude');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tb_transaction_dtl')) {
            Schema::table('tb_transaction_dtl', function (Blueprint $table) {
                foreach (['latitude', 'longitude'] as $column) {
                    if (Schema::hasColumn('tb_transaction_dtl', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('tb_transaction_collection_photo')) {
            Schema::table('tb_transaction_collection_photo', function (Blueprint $table) {
                foreach (['latitude', 'longitude'] as $column) {
                    if (Schema::hasColumn('tb_transaction_collection_photo', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('tb_transaction_customer_confirmation')) {
            Schema::table('tb_transaction_customer_confirmation', function (Blueprint $table) {
                foreach (['pin_ready_latitude', 'pin_ready_longitude', 'confirmed_latitude', 'confirmed_longitude'] as $column) {
                    if (Schema::hasColumn('tb_transaction_customer_confirmation', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
