<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_user')) {
            return;
        }

        Schema::table('tb_user', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_user', 'mobile_training_mode')) {
                $table->boolean('mobile_training_mode')
                    ->default(false)
                    ->after('inactive')
                    ->comment('โหมดฝึกอบรม/ทดสอบแอปมือถือ');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_user')) {
            return;
        }

        Schema::table('tb_user', function (Blueprint $table) {
            if (Schema::hasColumn('tb_user', 'mobile_training_mode')) {
                $table->dropColumn('mobile_training_mode');
            }
        });
    }
};
