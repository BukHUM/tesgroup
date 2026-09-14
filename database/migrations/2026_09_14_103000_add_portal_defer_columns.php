<?php

use App\Support\SchemaCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_transaction')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                if (! Schema::hasColumn('tb_transaction', 'allow_portal_defer')) {
                    $table->unsignedTinyInteger('allow_portal_defer')->default(0)
                        ->after('customer_confirmed_via')
                        ->comment('โรงกำจัดอนุญาตให้ยืนยันพอร์ทัลทีหลัง');
                }
                if (! Schema::hasColumn('tb_transaction', 'allow_portal_defer_by')) {
                    $table->unsignedBigInteger('allow_portal_defer_by')->nullable()
                        ->after('allow_portal_defer');
                }
                if (! Schema::hasColumn('tb_transaction', 'allow_portal_defer_at')) {
                    $table->timestamp('allow_portal_defer_at')->nullable()
                        ->after('allow_portal_defer_by');
                }
            });
        }

        if (Schema::hasTable('tb_transaction_customer_confirmation')) {
            Schema::table('tb_transaction_customer_confirmation', function (Blueprint $table) {
                if (! Schema::hasColumn('tb_transaction_customer_confirmation', 'portal_deferred_at')) {
                    $table->timestamp('portal_deferred_at')->nullable()
                        ->after('signature_pin_verified_at')
                        ->comment('พนักงาน mark ลูกค้ายืนยันพอร์ทัลทีหลัง');
                }
            });
        }

        SchemaCache::reset();
    }

    public function down(): void
    {
        if (Schema::hasTable('tb_transaction')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                foreach (['allow_portal_defer_at', 'allow_portal_defer_by', 'allow_portal_defer'] as $column) {
                    if (Schema::hasColumn('tb_transaction', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('tb_transaction_customer_confirmation')) {
            Schema::table('tb_transaction_customer_confirmation', function (Blueprint $table) {
                if (Schema::hasColumn('tb_transaction_customer_confirmation', 'portal_deferred_at')) {
                    $table->dropColumn('portal_deferred_at');
                }
            });
        }

        SchemaCache::reset();
    }
};
