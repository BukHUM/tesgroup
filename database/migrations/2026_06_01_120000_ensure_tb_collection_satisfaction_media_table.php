<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * staging: migration 2026_05_26_292000 อาจถูกบันทึกว่า Ran แล้วแต่ตารางไม่ถูกสร้าง
 * (index name ยาวเกิน 64 ตัวใน MySQL เวอร์ชันเก่า) — migration นี้สร้างตารางถ้ายังไม่มี
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_collection_satisfaction_media')) {
            return;
        }

        Schema::create('tb_collection_satisfaction_media', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('collection_satisfaction_id');
            $table->string('media_type', 16)->comment('image|video');
            $table->string('storage_path', 512);
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 64);
            $table->unsignedInteger('file_size')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('collection_satisfaction_id', 'tb_csat_media_satisfaction_idx');
        });
    }

    public function down(): void
    {
        // ไม่ drop — ตารางหลักอยู่ที่ migration 2026_05_26_292000
    }
};
