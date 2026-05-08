<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Drop tables that are not referenced anywhere in the codebase (legacy / unused).
        // These were created by migrations but have no matching Models/Queries usage.
        Schema::dropIfExists('tb_transaction_manual');
        Schema::dropIfExists('tb_transaction_contract');

        // 2) Normalize non-core table names to match the app's "tb_*" convention.
        // Laravel core tables are excluded from renames: migrations, sessions, personal_access_tokens, telescope_*.

        // notifications -> tb_notifications (has FK to tb_user)
        if (Schema::hasTable('notifications') && !Schema::hasTable('tb_notifications')) {
            Schema::table('notifications', function (Blueprint $table) {
                // Constraint name is auto-generated; dropping by column list is safest.
                if (Schema::hasColumn('notifications', 'user_id')) {
                    $table->dropForeign(['user_id']);
                }
            });

            Schema::rename('notifications', 'tb_notifications');

            Schema::table('tb_notifications', function (Blueprint $table) {
                if (Schema::hasColumn('tb_notifications', 'user_id')) {
                    $table->foreign('user_id')->references('id')->on('tb_user')->onDelete('cascade');
                    $table->index(['user_id', 'is_read']);
                    $table->index('created_at');
                }
            });
        }

        // audit_logs -> tb_audit_logs
        if (Schema::hasTable('audit_logs') && !Schema::hasTable('tb_audit_logs')) {
            Schema::rename('audit_logs', 'tb_audit_logs');
        }

        // roles -> tb_roles
        if (Schema::hasTable('roles') && !Schema::hasTable('tb_roles')) {
            Schema::rename('roles', 'tb_roles');
        }

        // user_roles -> tb_user_roles (pivot)
        if (Schema::hasTable('user_roles') && !Schema::hasTable('tb_user_roles')) {
            Schema::rename('user_roles', 'tb_user_roles');
        }

        // 3) Add table comments (MySQL / MariaDB).
        // Use concise, user-facing descriptions so opening the DB immediately explains purpose.
        $this->commentTable('tb_parent_zone', 'โซน/พื้นที่หลักสำหรับโรงพยาบาลและหน่วยงาน');
        $this->commentTable('tb_waste_type', 'ประเภทของเสีย');
        $this->commentTable('tb_qrcode_pre_fix', 'คำนำหน้า QR Code / Prefix สำหรับการสร้างรหัส');
        $this->commentTable('tb_appversion', 'เวอร์ชันแอป (สำหรับแจ้ง/บังคับอัปเดต)');
        $this->commentTable('tb_factory', 'ข้อมูลโรงงาน/ปลายทาง');
        $this->commentTable('tb_hospital', 'ข้อมูลโรงพยาบาล/ต้นทาง');
        $this->commentTable('tb_supplier', 'ข้อมูลผู้ขาย/ซัพพลายเออร์');
        $this->commentTable('tb_car', 'ข้อมูลรถขนส่ง');
        $this->commentTable('tb_tank_qrcde', 'ทะเบียนถัง/QR Code ของถัง (master)');
        $this->commentTable('tb_department', 'แผนก/หน่วยงาน');
        $this->commentTable('tb_user', 'ผู้ใช้งานระบบ (Web/Mobile) + สิทธิ์พื้นฐาน');
        $this->commentTable('tb_itemgroup', 'กลุ่มสินค้า/วัสดุ');
        $this->commentTable('tb_item_qrcde', 'รายการสินค้า/วัสดุพร้อม QR Code');
        $this->commentTable('tb_buyitem', 'บันทึกการซื้อ/รับสินค้า/วัสดุ');
        $this->commentTable('tb_hospital_contract', 'สัญญาโรงพยาบาล');
        $this->commentTable('tb_transaction', 'ธุรกรรมการขนส่ง/รายการขนส่ง (หัวเอกสาร)');
        $this->commentTable('tb_transaction_dtl', 'รายละเอียดธุรกรรมการขนส่ง (ถัง/น้ำหนัก/รายการย่อย)');
        $this->commentTable('tb_transaction_sign', 'ลายเซ็น/ผู้ลงนามของธุรกรรม');
        $this->commentTable('tb_checkin', 'ข้อมูลเช็คอิน/เวลาเข้าพื้นที่/จุดปฏิบัติงาน');
        $this->commentTable('tb_transaction_emp', 'พนักงานที่เกี่ยวข้องกับธุรกรรม');
        $this->commentTable('tb_printers', 'อุปกรณ์เครื่องพิมพ์ (เชื่อมต่อ/ตั้งค่า)');
        $this->commentTable('tb_scales', 'อุปกรณ์เครื่องชั่ง (เชื่อมต่อ/ตั้งค่า)');
        $this->commentTable('tb_inverters', 'อุปกรณ์อินเวอร์เตอร์/ตัวควบคุม (เชื่อมต่อ/ตั้งค่า)');

        $this->commentTable('tb_roles', 'บทบาท/Role สำหรับกำหนดสิทธิ์');
        $this->commentTable('tb_user_roles', 'ความสัมพันธ์ผู้ใช้-บทบาท (Pivot)');
        $this->commentTable('tb_audit_logs', 'บันทึกการใช้งาน/ประวัติการกระทำ (Audit Trail)');
        $this->commentTable('tb_notifications', 'การแจ้งเตือนในระบบ (Web)');

        // Laravel core / tools tables (no renames, but comments are ok)
        $this->commentTable('migrations', 'Laravel core: ประวัติการรัน migration');
        $this->commentTable('personal_access_tokens', 'Laravel Sanctum: access tokens');
        $this->commentTable('sessions', 'Laravel core: session storage');
        $this->commentTable('telescope_entries', 'Laravel Telescope: request/exception entries');
        $this->commentTable('telescope_entries_tags', 'Laravel Telescope: tags for entries');
        $this->commentTable('telescope_monitoring', 'Laravel Telescope: monitored tags');
    }

    public function down(): void
    {
        // Revert comments (set to empty).
        foreach ([
            'tb_parent_zone','tb_waste_type','tb_qrcode_pre_fix','tb_appversion','tb_factory','tb_hospital',
            'tb_supplier','tb_car','tb_tank_qrcde','tb_department','tb_user','tb_itemgroup','tb_item_qrcde',
            'tb_buyitem','tb_hospital_contract','tb_transaction','tb_transaction_dtl','tb_transaction_sign',
            'tb_checkin','tb_transaction_emp','tb_printers','tb_scales','tb_inverters','tb_roles','tb_user_roles',
            'tb_audit_logs','tb_notifications','migrations','personal_access_tokens','sessions','telescope_entries',
            'telescope_entries_tags','telescope_monitoring'
        ] as $table) {
            $this->commentTable($table, '');
        }

        // Revert renames (best-effort).
        if (Schema::hasTable('tb_user_roles') && !Schema::hasTable('user_roles')) {
            Schema::rename('tb_user_roles', 'user_roles');
        }
        if (Schema::hasTable('tb_roles') && !Schema::hasTable('roles')) {
            Schema::rename('tb_roles', 'roles');
        }
        if (Schema::hasTable('tb_audit_logs') && !Schema::hasTable('audit_logs')) {
            Schema::rename('tb_audit_logs', 'audit_logs');
        }

        if (Schema::hasTable('tb_notifications') && !Schema::hasTable('notifications')) {
            Schema::table('tb_notifications', function (Blueprint $table) {
                if (Schema::hasColumn('tb_notifications', 'user_id')) {
                    $table->dropForeign(['user_id']);
                }
            });

            Schema::rename('tb_notifications', 'notifications');

            Schema::table('notifications', function (Blueprint $table) {
                if (Schema::hasColumn('notifications', 'user_id')) {
                    $table->foreign('user_id')->references('id')->on('tb_user')->onDelete('cascade');
                }
            });
        }

        // Dropped legacy tables are not recreated automatically in down() on purpose.
    }

    private function commentTable(string $table, string $comment): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        $comment = str_replace("'", "''", $comment);
        DB::statement("ALTER TABLE `{$table}` COMMENT='{$comment}'");
    }
};

