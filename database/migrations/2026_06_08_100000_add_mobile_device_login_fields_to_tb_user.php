<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_user')) {
            return;
        }

        Schema::table('tb_user', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_user', 'mobile_device_id')) {
                $table->string('mobile_device_id', 32)
                    ->nullable()
                    ->unique('tb_user_mobile_device_id_unique')
                    ->after('mobile_training_mode')
                    ->comment('IMEI หรือรหัสเครื่องที่ลงทะเบียนสำหรับ login แอป');
            }
            if (! Schema::hasColumn('tb_user', 'mobile_login_mode')) {
                $table->string('mobile_login_mode', 16)
                    ->default('both')
                    ->after('mobile_device_id')
                    ->comment('imei | username | both');
            }
            if (! Schema::hasColumn('tb_user', 'mobile_device_note')) {
                $table->string('mobile_device_note', 255)
                    ->nullable()
                    ->after('mobile_login_mode')
                    ->comment('หมายเหตุเครื่องมือถือ');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_user')) {
            return;
        }

        Schema::table('tb_user', function (Blueprint $table) {
            if (Schema::hasColumn('tb_user', 'mobile_device_id')) {
                $table->dropUnique('tb_user_mobile_device_id_unique');
            }
            foreach (['mobile_device_note', 'mobile_login_mode', 'mobile_device_id'] as $col) {
                if (Schema::hasColumn('tb_user', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
