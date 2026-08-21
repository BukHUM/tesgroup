<?php

use App\Support\SchemaCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_transaction_customer_confirmation')) {
            return;
        }

        Schema::table('tb_transaction_customer_confirmation', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_transaction_customer_confirmation', 'signature_pin_verified_at')) {
                $table->timestamp('signature_pin_verified_at')->nullable()
                    ->after('pin_expires_at')
                    ->comment('ลูกค้าใส่ PIN ก่อนลงลายเซ็น (โหมด signature)');
            }
        });

        SchemaCache::reset();
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_transaction_customer_confirmation')) {
            return;
        }

        Schema::table('tb_transaction_customer_confirmation', function (Blueprint $table) {
            if (Schema::hasColumn('tb_transaction_customer_confirmation', 'signature_pin_verified_at')) {
                $table->dropColumn('signature_pin_verified_at');
            }
        });

        SchemaCache::reset();
    }
};
