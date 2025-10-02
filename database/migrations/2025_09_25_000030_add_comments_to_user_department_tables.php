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
        // Add comments to tb_user table
        if (Schema::hasTable('tb_user')) {
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN uname VARCHAR(50) NOT NULL COMMENT 'ชื่อผู้ใช้'");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN full_name VARCHAR(255) NULL COMMENT 'ชื่อ-นามสกุล'");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN phone VARCHAR(50) NULL COMMENT 'เบอร์โทรศัพท์'");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN email VARCHAR(50) NULL COMMENT 'อีเมล'");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN note VARCHAR(255) NULL COMMENT 'หมายเหตุ'");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN password VARCHAR(255) NULL COMMENT 'รหัสผ่าน'");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN user_img VARCHAR(255) NULL COMMENT 'รูปภาพผู้ใช้'");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN user_level VARCHAR(5) NULL COMMENT 'ระดับผู้ใช้'");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN user_code VARCHAR(20) NULL COMMENT 'รหัสผู้ใช้'");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN qrcode VARCHAR(50) NULL COMMENT 'รหัส QR Code'");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN buy_id BIGINT NULL COMMENT 'รหัสการซื้อ'");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN update_by BIGINT NULL COMMENT 'ผู้แก้ไขล่าสุด'");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN gen_lot VARCHAR(20) NULL COMMENT 'รุ่น/ล็อต'");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN seq INT NULL COMMENT 'ลำดับ'");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN old_uid VARCHAR(5) NULL COMMENT 'รหัสผู้ใช้เดิม'");
        }

        // Add comments to tb_department table
        if (Schema::hasTable('tb_department')) {
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN dep_id VARCHAR(3) NOT NULL COMMENT 'รหัสแผนก'");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN dep_name VARCHAR(255) NOT NULL COMMENT 'ชื่อแผนก'");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN note VARCHAR(255) NULL COMMENT 'หมายเหตุ'");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_login VARCHAR(255) NULL COMMENT 'สิทธิ์เข้าสู่ระบบ'");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_user VARCHAR(255) NULL COMMENT 'สิทธิ์จัดการผู้ใช้'");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_hospital VARCHAR(255) NULL COMMENT 'สิทธิ์จัดการโรงพยาบาล'");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_factory VARCHAR(255) NULL COMMENT 'สิทธิ์จัดการโรงกำจัดมูลฝอย'");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_tank VARCHAR(255) NULL COMMENT 'สิทธิ์จัดการถัง'");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_waste_type VARCHAR(255) NULL COMMENT 'สิทธิ์จัดการประเภทมูลฝอย'");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_transection VARCHAR(255) NULL COMMENT 'สิทธิ์จัดการรายการ'");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_qrcode VARCHAR(255) NULL COMMENT 'สิทธิ์จัดการ QR Code'");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_report VARCHAR(255) NULL COMMENT 'สิทธิ์ดูรายงาน'");
        }

        // Add comments to tb_supplier table
        if (Schema::hasTable('tb_supplier')) {
            DB::statement("ALTER TABLE tb_supplier MODIFY COLUMN sup_code VARCHAR(15) NULL COMMENT 'รหัสผู้จำหน่าย'");
            DB::statement("ALTER TABLE tb_supplier MODIFY COLUMN sup_name VARCHAR(50) NOT NULL COMMENT 'ชื่อผู้จำหน่าย'");
            DB::statement("ALTER TABLE tb_supplier MODIFY COLUMN update_by BIGINT NOT NULL DEFAULT 0 COMMENT 'ผู้แก้ไขล่าสุด'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove comments from tables (set to empty string)
        if (Schema::hasTable('tb_user')) {
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN uname VARCHAR(50) NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN full_name VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN phone VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN email VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN note VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN password VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN user_img VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN user_level VARCHAR(5) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN user_code VARCHAR(20) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN qrcode VARCHAR(50) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN buy_id BIGINT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN update_by BIGINT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN gen_lot VARCHAR(20) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN seq INT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_user MODIFY COLUMN old_uid VARCHAR(5) NULL COMMENT ''");
        }

        if (Schema::hasTable('tb_department')) {
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN dep_id VARCHAR(3) NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN dep_name VARCHAR(255) NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN note VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_login VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_user VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_hospital VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_factory VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_tank VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_waste_type VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_transection VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_qrcode VARCHAR(255) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_department MODIFY COLUMN web_report VARCHAR(255) NULL COMMENT ''");
        }

        if (Schema::hasTable('tb_supplier')) {
            DB::statement("ALTER TABLE tb_supplier MODIFY COLUMN sup_code VARCHAR(15) NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_supplier MODIFY COLUMN sup_name VARCHAR(50) NOT NULL COMMENT ''");
            DB::statement("ALTER TABLE tb_supplier MODIFY COLUMN update_by BIGINT NOT NULL DEFAULT 0 COMMENT ''");
        }
    }
};
