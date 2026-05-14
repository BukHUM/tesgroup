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
            if (! Schema::hasColumn('tb_hospital', 'collection_schedule_note')) {
                $table->text('collection_schedule_note')->nullable()->after('note')->comment('รายละเอียดเวลาเข้าเก็บขน (ไม่บังคับ)');
            }
            if (! Schema::hasColumn('tb_hospital', 'contract_document_path')) {
                $table->string('contract_document_path', 500)->nullable()->after('collection_schedule_note')->comment('พาธไฟล์สัญญา (storage/public)');
            }
            if (! Schema::hasColumn('tb_hospital', 'contract_document_original_name')) {
                $table->string('contract_document_original_name', 255)->nullable()->after('contract_document_path')->comment('ชื่อไฟล์เดิมตอนอัปโหลด');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            return;
        }

        Schema::table('tb_hospital', function (Blueprint $table) {
            foreach (['contract_document_original_name', 'contract_document_path', 'collection_schedule_note'] as $col) {
                if (Schema::hasColumn('tb_hospital', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
