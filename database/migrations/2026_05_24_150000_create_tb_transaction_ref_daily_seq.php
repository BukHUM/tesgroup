<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_transaction_ref_daily_seq')) {
            return;
        }

        Schema::create('tb_transaction_ref_daily_seq', function (Blueprint $table) {
            $table->date('seq_date')->primary()->comment('วันที่ doc_date สำหรับลำดับ ref_no');
            $table->unsignedInteger('last_seq')->default(0)->comment('ลำดับล่าสุด TN-yymmddxxxxx ของวันนั้น');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_transaction_ref_daily_seq');
    }
};
