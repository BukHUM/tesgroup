<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * เพิ่มสถานะเครื่องสำรอง (spare) ให้ปริ๊นเตอร์ / เครื่องชั่ง / เครื่องแปลงไฟ
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->setStatusEnum(['active', 'maintenance', 'spare', 'inactive']);
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            foreach (['tb_printers', 'tb_scales', 'tb_inverters'] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'status')) {
                    DB::table($table)->where('status', 'spare')->update(['status' => 'active']);
                }
            }
        }

        $this->setStatusEnum(['active', 'maintenance', 'inactive']);
    }

    /**
     * @param  list<string>  $values
     */
    private function setStatusEnum(array $values): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        $enum = implode(',', array_map(fn (string $v) => "'".$v."'", $values));

        foreach (['tb_printers', 'tb_scales', 'tb_inverters'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'status')) {
                continue;
            }

            DB::statement("ALTER TABLE `{$table}` MODIFY `status` ENUM({$enum}) NOT NULL DEFAULT 'active'");
        }
    }
};
