<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * น้ำหนักถัง, ตำแหน่ง/พิกัด, รูปถัง, โรงพยาบาล (ถ้ามี)
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_tank_qrcde')) {
            return;
        }

        Schema::table('tb_tank_qrcde', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_tank_qrcde', 'tank_weight')) {
                $table->decimal('tank_weight', 10, 2)->nullable()->after('capacity')->comment('น้ำหนักถัง (กก.)');
            }
            if (! Schema::hasColumn('tb_tank_qrcde', 'location_note')) {
                $table->string('location_note', 500)->nullable()->after('note')->comment('ตำแหน่ง/พื้นที่ตั้งถัง');
            }
            if (! Schema::hasColumn('tb_tank_qrcde', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('location_note')->comment('ละติจูด');
            }
            if (! Schema::hasColumn('tb_tank_qrcde', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude')->comment('ลองติจูด');
            }
            if (! Schema::hasColumn('tb_tank_qrcde', 'photo_path')) {
                $table->string('photo_path', 500)->nullable()->after('longitude')->comment('พาธรูปถัง (public disk)');
            }
            if (! Schema::hasColumn('tb_tank_qrcde', 'hospital_id')) {
                $table->unsignedBigInteger('hospital_id')->nullable()->after('photo_path')->comment('โรงพยาบาลที่ตั้งถัง');
            }
        });

        if (Schema::hasTable('tb_hospital') && Schema::hasColumn('tb_tank_qrcde', 'hospital_id')) {
            try {
                Schema::table('tb_tank_qrcde', function (Blueprint $table) {
                    $table->foreign('hospital_id')->references('id')->on('tb_hospital')->nullOnDelete();
                });
            } catch (Throwable $e) {
                // FK อาจมีอยู่แล้วบนบาง environment
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_tank_qrcde')) {
            return;
        }

        Schema::table('tb_tank_qrcde', function (Blueprint $table) {
            if (Schema::hasColumn('tb_tank_qrcde', 'hospital_id')) {
                try {
                    $table->dropForeign(['hospital_id']);
                } catch (Throwable $e) {
                }
            }
        });

        Schema::table('tb_tank_qrcde', function (Blueprint $table) {
            foreach (['hospital_id', 'photo_path', 'longitude', 'latitude', 'location_note', 'tank_weight'] as $col) {
                if (Schema::hasColumn('tb_tank_qrcde', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
