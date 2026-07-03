<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_user')) {
            Schema::table('tb_user', function (Blueprint $table) {
                if (! Schema::hasColumn('tb_user', 'mobile_allow_outside_factory_checkin')) {
                    $table->boolean('mobile_allow_outside_factory_checkin')
                        ->nullable()
                        ->after('mobile_training_mode')
                        ->comment('null=ใช้ค่าทั้งระบบ, 1=เช็คอินนอกพื้นที่ได้, 0=บังคับในพื้นที่');
                }
                if (! Schema::hasColumn('tb_user', 'mobile_show_all_start_work_factories')) {
                    $table->boolean('mobile_show_all_start_work_factories')
                        ->nullable()
                        ->after('mobile_allow_outside_factory_checkin')
                        ->comment('null=ใช้ค่าทั้งระบบ, 1=แสดงโรงกำจัดทั้งหมด, 0=แสดงเฉพาะที่กำหนด');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tb_user')) {
            Schema::table('tb_user', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('tb_user', 'mobile_allow_outside_factory_checkin')) {
                    $cols[] = 'mobile_allow_outside_factory_checkin';
                }
                if (Schema::hasColumn('tb_user', 'mobile_show_all_start_work_factories')) {
                    $cols[] = 'mobile_show_all_start_work_factories';
                }
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
