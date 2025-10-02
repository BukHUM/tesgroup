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
        // Add comments to tb_parent_zone table
        if (Schema::hasTable('tb_parent_zone')) {
            DB::statement("ALTER TABLE tb_parent_zone MODIFY COLUMN parent_zone_code VARCHAR(50) NULL COMMENT 'รหัสเขต'");
            DB::statement("ALTER TABLE tb_parent_zone MODIFY COLUMN parent_zone_name VARCHAR(255) NOT NULL COMMENT 'ชื่อเขต'");
            DB::statement("ALTER TABLE tb_parent_zone MODIFY COLUMN inactive SMALLINT NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน'");
            DB::statement("ALTER TABLE tb_parent_zone MODIFY COLUMN update_by BIGINT NOT NULL DEFAULT 0 COMMENT 'ผู้แก้ไขล่าสุด'");
        }

        // Add comments to tb_factory table
        if (Schema::hasTable('tb_factory')) {
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN shot_name VARCHAR(255) NOT NULL COMMENT 'ชื่อย่อโรงกำจัดมูลฝอย'");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN full_name VARCHAR(255) NOT NULL COMMENT 'ชื่อเต็มโรงกำจัดมูลฝอย'");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN factory_code VARCHAR(10) NULL COMMENT 'รหัสโรงกำจัดมูลฝอย'");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN address VARCHAR(255) NULL COMMENT 'ที่อยู่'");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN phone VARCHAR(100) NULL COMMENT 'เบอร์โทรศัพท์'");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN fax VARCHAR(100) NULL COMMENT 'เบอร์แฟกซ์'");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN latitude VARCHAR(50) NULL COMMENT 'ละติจูด'");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN longitude VARCHAR(50) NULL COMMENT 'ลองจิจูด'");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN note VARCHAR(255) NULL COMMENT 'หมายเหตุ'");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN parent_zone_id BIGINT NULL COMMENT 'รหัสเขต'");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN update_by BIGINT NULL COMMENT 'ผู้แก้ไขล่าสุด'");
        }

        // Add comments to tb_waste_type table
        if (Schema::hasTable('tb_waste_type')) {
            DB::statement("ALTER TABLE tb_waste_type MODIFY COLUMN waste_name VARCHAR(255) NOT NULL COMMENT 'ชื่อประเภทมูลฝอย'");
            DB::statement("ALTER TABLE tb_waste_type MODIFY COLUMN note VARCHAR(255) NULL COMMENT 'หมายเหตุ'");
            DB::statement("ALTER TABLE tb_waste_type MODIFY COLUMN update_by BIGINT NULL COMMENT 'ผู้แก้ไขล่าสุด'");
        }

        // Add comments to tb_hospital table
        if (Schema::hasTable('tb_hospital')) {
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN hospital_name VARCHAR(255) NOT NULL COMMENT 'ชื่อโรงพยาบาล'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN tel VARCHAR(100) NULL COMMENT 'เบอร์โทรศัพท์'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN time_in TIME NULL COMMENT 'เวลารับบริการ'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN time_out TIME NULL COMMENT 'เวลาปิดบริการ'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN latitude VARCHAR(50) NULL COMMENT 'ละติจูด'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN longitude VARCHAR(50) NULL COMMENT 'ลองจิจูด'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN email011 VARCHAR(255) NULL COMMENT 'อีเมลหลัก'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN email012 VARCHAR(255) NULL COMMENT 'อีเมลสำรอง'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN email02 VARCHAR(255) NULL COMMENT 'อีเมลเพิ่มเติม 1'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN email03 VARCHAR(255) NULL COMMENT 'อีเมลเพิ่มเติม 2'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN email04 VARCHAR(255) NULL COMMENT 'อีเมลเพิ่มเติม 3'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN email05 VARCHAR(255) NULL COMMENT 'อีเมลเพิ่มเติม 4'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN zone_id VARCHAR(50) NULL COMMENT 'รหัสโซน'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN hospital_code VARCHAR(50) NULL COMMENT 'รหัสโรงพยาบาล'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN hospital_type VARCHAR(50) NULL COMMENT 'ประเภทโรงพยาบาล'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN payment_type1 VARCHAR(50) NULL COMMENT 'ประเภทการชำระเงิน 1'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN payment_type2 VARCHAR(50) NULL COMMENT 'ประเภทการชำระเงิน 2'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN payment_type3 VARCHAR(50) NULL COMMENT 'ประเภทการชำระเงิน 3'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN note TEXT NULL COMMENT 'หมายเหตุ'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN parent_zone_id BIGINT NULL COMMENT 'รหัสเขต'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN old_hospital_id BIGINT NULL COMMENT 'รหัสโรงพยาบาลเดิม'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN contract_id BIGINT NULL COMMENT 'รหัสสัญญา'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN created_by BIGINT NOT NULL DEFAULT 0 COMMENT 'ผู้สร้าง'");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN updated_by BIGINT NOT NULL DEFAULT 0 COMMENT 'ผู้แก้ไขล่าสุด'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove comments from tables (set to empty string)
        if (Schema::hasTable('tb_parent_zone')) {
            DB::statement("ALTER TABLE tb_parent_zone MODIFY COLUMN parent_zone_code VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_parent_zone MODIFY COLUMN parent_zone_name VARCHAR(255) NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_parent_zone MODIFY COLUMN inactive SMALLINT NOT NULL DEFAULT 0 COMMENT ''");
            DB::statement("ALTER TABLE tb_parent_zone MODIFY COLUMN update_by BIGINT NOT NULL DEFAULT 0 COMMENT ''");
        }

        if (Schema::hasTable('tb_factory')) {
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN shot_name VARCHAR(255) NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN full_name VARCHAR(255) NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN factory_code VARCHAR(10) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN address VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN phone VARCHAR(100) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN fax VARCHAR(100) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN latitude VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN longitude VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN note VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN parent_zone_id BIGINT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_factory MODIFY COLUMN update_by BIGINT NULL COMMENT ''");
        }

        if (Schema::hasTable('tb_waste_type')) {
            DB::statement("ALTER TABLE tb_waste_type MODIFY COLUMN waste_name VARCHAR(255) NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_waste_type MODIFY COLUMN note VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_waste_type MODIFY COLUMN update_by BIGINT NULL COMMENT ''");
        }

        if (Schema::hasTable('tb_hospital')) {
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN hospital_name VARCHAR(255) NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN tel VARCHAR(100) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN time_in TIME NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN time_out TIME NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN latitude VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN longitude VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN email011 VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN email012 VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN email02 VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN email03 VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN email04 VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN email05 VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN zone_id VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN hospital_code VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN hospital_type VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN payment_type1 VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN payment_type2 VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN payment_type3 VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN note TEXT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN parent_zone_id BIGINT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN old_hospital_id BIGINT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN contract_id BIGINT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN created_by BIGINT NOT NULL DEFAULT 0 COMMENT ''");
            DB::statement("ALTER TABLE tb_hospital MODIFY COLUMN updated_by BIGINT NOT NULL DEFAULT 0 COMMENT ''");
        }
    }
};
