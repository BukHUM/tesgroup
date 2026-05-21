<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_hospital_type', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('inactive')->default(0)->comment('สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน');
            $table->string('type_name', 50)->unique()->comment('ชื่อประเภทโรงพยาบาล');
            $table->bigInteger('update_by')->nullable()->comment('ผู้แก้ไขล่าสุด');
            $table->timestamps();
        });

        $defaults = ['รัฐบาล', 'เอกชน', 'มหาวิทยาลัย', 'ทหาร'];
        $now = now();

        foreach ($defaults as $name) {
            DB::table('tb_hospital_type')->insert([
                'inactive' => 0,
                'type_name' => $name,
                'update_by' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (Schema::hasTable('tb_hospital')) {
            $inUse = DB::table('tb_hospital')
                ->whereNotNull('hospital_type')
                ->where('hospital_type', '!=', '')
                ->distinct()
                ->pluck('hospital_type');

            $existing = DB::table('tb_hospital_type')->pluck('type_name')->all();

            foreach ($inUse as $name) {
                if (! in_array($name, $existing, true)) {
                    DB::table('tb_hospital_type')->insert([
                        'inactive' => 0,
                        'type_name' => $name,
                        'update_by' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_hospital_type');
    }
};
