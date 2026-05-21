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
            if (! Schema::hasColumn('tb_hospital', 'contract_end_date')) {
                $table->date('contract_end_date')->nullable()->after('contract_document_original_name')
                    ->comment('วันที่สิ้นสุดสัญญา (สำหรับแจ้งเตือน/เงื่อนไขในอนาคต)');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            return;
        }

        Schema::table('tb_hospital', function (Blueprint $table) {
            if (Schema::hasColumn('tb_hospital', 'contract_end_date')) {
                $table->dropColumn('contract_end_date');
            }
        });
    }
};
