<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add comments to tb_transaction table
        if (Schema::hasTable('tb_transaction')) {
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN doc_date DATE NOT NULL COMMENT 'วันที่ทำรายการ'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN ref_no VARCHAR(25) NULL COMMENT 'เลขที่อ้างอิง'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN hospital_id INT NOT NULL COMMENT 'รหัสโรงพยาบาล'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN factory_id INT NOT NULL COMMENT 'รหัสโรงกำจัดมูลฝอย'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN driver_id INT NOT NULL COMMENT 'รหัสคนขับรถ'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN worker_id1 INT NULL COMMENT 'รหัสพนักงานคนที่ 1'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN worker_id2 INT NULL COMMENT 'รหัสพนักงานคนที่ 2'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN worker_id3 INT NULL COMMENT 'รหัสพนักงานคนที่ 3'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN worker_id4 INT NULL COMMENT 'รหัสพนักงานคนที่ 4'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN worker_id5 INT NULL COMMENT 'รหัสพนักงานคนที่ 5'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN car_id INT NOT NULL COMMENT 'รหัสรถ'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN waste_type_id INT NOT NULL COMMENT 'รหัสประเภทมูลฝอย'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN tank_ids VARCHAR(50) NULL COMMENT 'รหัสถังที่ใช้ (คั่นด้วยจุลภาค)'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN note VARCHAR(255) NULL COMMENT 'หมายเหตุ'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN ref_transaction_id BIGINT NULL COMMENT 'รหัสรายการอ้างอิง'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN created_by INT NOT NULL COMMENT 'ผู้สร้างรายการ'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN request_edit_by INT NULL COMMENT 'ผู้ขอแก้ไข'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN approve_edit_by INT NULL COMMENT 'ผู้อนุมัติการแก้ไข'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN edit_by INT NULL COMMENT 'ผู้แก้ไข'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN new_transaction_id BIGINT NULL COMMENT 'รหัสรายการใหม่หลังแก้ไข'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN time_in VARCHAR(6) NULL COMMENT 'เวลาขาเข้า (HHMMSS)'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN time_out VARCHAR(6) NULL COMMENT 'เวลาขาออก (HHMMSS)'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN tankcar CHAR(1) NOT NULL DEFAULT 'N' COMMENT 'รถถัง Y=ใช่ N=ไม่ใช่'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN qty INT NOT NULL DEFAULT 0 COMMENT 'จำนวน'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN plan_id BIGINT NULL COMMENT 'รหัสแผน'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN plan_group VARCHAR(20) NULL COMMENT 'กลุ่มแผน'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN contract_id INT NULL COMMENT 'รหัสสัญญา'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN tn_contract_id INT NULL COMMENT 'รหัสสัญญา TN'");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN update_by BIGINT NULL COMMENT 'ผู้แก้ไขล่าสุด'");
        }

        // Add comments to tb_transaction_dtl table
        if (Schema::hasTable('tb_transaction_dtl')) {
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN transaction_id BIGINT NOT NULL COMMENT 'รหัสรายการหลัก'");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN seq SMALLINT NOT NULL COMMENT 'ลำดับรายการ'");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN waste_type_id INT NOT NULL COMMENT 'รหัสประเภทมูลฝอย'");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN qr_id BIGINT NOT NULL COMMENT 'รหัส QR Code'");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN tank_weight DECIMAL(5,2) NOT NULL COMMENT 'น้ำหนักถัง (กิโลกรัม)'");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN waste_weight DECIMAL(7,2) NOT NULL COMMENT 'น้ำหนักมูลฝอย (กิโลกรัม)'");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN tank_waste_weight DECIMAL(7,2) NOT NULL COMMENT 'น้ำหนักรวมถังและมูลฝอย (กิโลกรัม)'");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN qrcode VARCHAR(50) NULL COMMENT 'รหัส QR Code (ข้อความ)'");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN is_scan VARCHAR(1) NULL COMMENT 'สถานะการสแกน Y=สแกนแล้ว N=ยังไม่สแกน'");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN update_by BIGINT NULL COMMENT 'ผู้แก้ไขล่าสุด'");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN delete_at TIMESTAMP NULL COMMENT 'วันที่ลบ (Soft Delete)'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove comments from tables (set to empty string)
        if (Schema::hasTable('tb_transaction')) {
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN doc_date DATE NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN ref_no VARCHAR(25) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN hospital_id INT NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN factory_id INT NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN driver_id INT NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN worker_id1 INT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN worker_id2 INT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN worker_id3 INT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN worker_id4 INT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN worker_id5 INT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN car_id INT NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN waste_type_id INT NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN tank_ids VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN note VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN ref_transaction_id BIGINT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN created_by INT NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN request_edit_by INT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN approve_edit_by INT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN edit_by INT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN new_transaction_id BIGINT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN time_in VARCHAR(6) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN time_out VARCHAR(6) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN tankcar CHAR(1) NOT NULL DEFAULT 'N' COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN qty INT NOT NULL DEFAULT 0 COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN plan_id BIGINT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN plan_group VARCHAR(20) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN contract_id INT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN tn_contract_id INT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction MODIFY COLUMN update_by BIGINT NULL COMMENT ''");
        }

        if (Schema::hasTable('tb_transaction_dtl')) {
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN transaction_id BIGINT NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN seq SMALLINT NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN waste_type_id INT NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN qr_id BIGINT NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN tank_weight DECIMAL(5,2) NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN waste_weight DECIMAL(7,2) NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN tank_waste_weight DECIMAL(7,2) NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN qrcode VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN is_scan VARCHAR(1) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN update_by BIGINT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_transaction_dtl MODIFY COLUMN delete_at TIMESTAMP NULL COMMENT ''");
        }
    }
};
