<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_transaction_recurrence_series')) {
            return;
        }

        Schema::create('tb_transaction_recurrence_series', function (Blueprint $table) {
            $table->string('id', 36)->primary()->comment('UUID — ตรงกับ recurrence_series_id ใน tb_transaction');
            $table->unsignedBigInteger('hospital_id')->comment('โรงพยาบาล');
            $table->unsignedBigInteger('factory_id')->nullable();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->unsignedBigInteger('anchor_transaction_id')->nullable()->comment('รายการแรกของชุด');
            $table->string('frequency', 20)->comment('daily|weekly|biweekly|monthly|flexible');
            $table->json('schedule_json')->nullable()->comment('ตารางยืดหยุ่น (flexible)');
            $table->date('doc_date_start')->comment('วันเริ่มรอบแรก');
            $table->date('repeat_until')->comment('ทำซ้ำถึงวันที่');
            $table->unsignedSmallInteger('occurrence_count')->default(0)->comment('จำนวนรายการในชุด');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index('hospital_id');
            $table->index('repeat_until');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_transaction_recurrence_series');
    }
};
