<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            return;
        }

        Schema::table('tb_hospital', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_hospital', 'customer_confirm_pin_hash')) {
                $table->string('customer_confirm_pin_hash', 255)->nullable()->after('note')
                    ->comment('bcrypt hash — PIN 6 หลักให้ลูกค้ายืนยันน้ำหนัก (ตั้งโดยเจ้าหน้าที่โรงกำจัด)');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            return;
        }

        Schema::table('tb_hospital', function (Blueprint $table) {
            if (Schema::hasColumn('tb_hospital', 'customer_confirm_pin_hash')) {
                $table->dropColumn('customer_confirm_pin_hash');
            }
        });
    }
};
