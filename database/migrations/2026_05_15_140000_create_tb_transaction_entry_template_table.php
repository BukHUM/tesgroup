<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_transaction_entry_template')) {
            return;
        }

        Schema::create('tb_transaction_entry_template', function (Blueprint $table) {
            $table->id();
            $table->string('template_type', 20)->comment('schedule | plan');
            $table->string('code', 64)->nullable()->comment('คีย์สำหรับ option value; ว่างได้สำหรับแถว placeholder');
            $table->string('label', 255);
            $table->string('plan_group', 40)->nullable();
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->text('description')->nullable()->comment('คำอธิบาย/คำแนะนำ (รอบเก็บ) หรือข้อความวันแผน (แผนงาน)');
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        $now = now();
        $rows = [
            ['template_type' => 'schedule', 'code' => '', 'label' => '— เลือกเทมเพลตรอบเก็บ —', 'plan_group' => null, 'plan_id' => null, 'description' => '', 'sort_order' => 0, 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['template_type' => 'schedule', 'code' => 'daily', 'label' => 'เก็บทุกวัน', 'plan_group' => 'FREQ_DAILY', 'plan_id' => null, 'description' => 'รอบเก็บรายวัน', 'sort_order' => 10, 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['template_type' => 'schedule', 'code' => 'wed', 'label' => 'เก็บทุกวันพุธ', 'plan_group' => 'FREQ_WED', 'plan_id' => null, 'description' => 'เช่น คลินิกที่กำหนดวันพุธ', 'sort_order' => 20, 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['template_type' => 'schedule', 'code' => 'mon_fri', 'label' => 'เก็บจันทร์–ศุกร์', 'plan_group' => 'FREQ_MON_FRI', 'plan_id' => null, 'description' => 'วันทำการ', 'sort_order' => 30, 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['template_type' => 'schedule', 'code' => 'contract_days', 'label' => 'กำหนดวันตามสัญญา (ระบุในหมายเหตุ)', 'plan_group' => 'CONTRACT_DAYS', 'plan_id' => null, 'description' => 'โปรดระบุวัน–เวลาในหมายเหตุด้านล่าง', 'sort_order' => 40, 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['template_type' => 'plan', 'code' => '', 'label' => '— เลือกเทมเพลตแผนงาน —', 'plan_group' => null, 'plan_id' => null, 'description' => '', 'sort_order' => 0, 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['template_type' => 'plan', 'code' => 'plan1', 'label' => 'แผน 1', 'plan_group' => 'PLAN1', 'plan_id' => 1, 'description' => 'ตามแผนงานหมายเลข 1', 'sort_order' => 10, 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['template_type' => 'plan', 'code' => 'plan2', 'label' => 'แผน 2', 'plan_group' => 'PLAN2', 'plan_id' => 2, 'description' => 'ตามแผนงานหมายเลข 2', 'sort_order' => 20, 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
            ['template_type' => 'plan', 'code' => 'plan3', 'label' => 'แผน 3', 'plan_group' => 'PLAN3', 'plan_id' => 3, 'description' => 'ตามแผนงานหมายเลข 3', 'sort_order' => 30, 'inactive' => 0, 'created_at' => $now, 'updated_at' => $now],
        ];

        DB::table('tb_transaction_entry_template')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_transaction_entry_template');
    }
};
