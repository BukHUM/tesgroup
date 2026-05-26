<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_tank_qrcde')) {
            DB::statement('
                UPDATE tb_tank_qrcde
                SET qrcode = tank_code
                WHERE tank_code IS NOT NULL AND TRIM(tank_code) <> \'\'
            ');
        }

        if (Schema::hasTable('tb_transaction_dtl') && Schema::hasColumn('tb_transaction_dtl', 'qrcode')) {
            DB::table('tb_transaction_dtl')
                ->where('qrcode', 'like', 'QR-BIN-%')
                ->update([
                    'qrcode' => DB::raw('SUBSTRING(qrcode, 4)'),
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tb_tank_qrcde')) {
            DB::statement('
                UPDATE tb_tank_qrcde
                SET qrcode = CONCAT(\'QR-\', tank_code)
                WHERE tank_code IS NOT NULL AND TRIM(tank_code) <> \'\'
                  AND (qrcode IS NULL OR qrcode = tank_code OR qrcode NOT LIKE \'QR-%\')
            ');
        }

        if (Schema::hasTable('tb_transaction_dtl') && Schema::hasColumn('tb_transaction_dtl', 'qrcode')) {
            DB::table('tb_transaction_dtl')
                ->where('qrcode', 'like', 'BIN-%')
                ->where('qrcode', 'not like', 'QR-%')
                ->update([
                    'qrcode' => DB::raw("CONCAT('QR-', qrcode)"),
                ]);
        }
    }
};
