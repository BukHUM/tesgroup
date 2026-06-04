<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_user') || ! Schema::hasColumn('tb_user', 'qrcode')) {
            return;
        }

        Schema::table('tb_user', function (Blueprint $table) {
            if (! Schema::hasIndex('tb_user', 'idx_user_qrcode')) {
                $table->index('qrcode', 'idx_user_qrcode');
            }

            if (! Schema::hasIndex('tb_user', 'idx_user_qrcode_inactive')) {
                $table->unique(['qrcode', 'inactive'], 'idx_user_qrcode_inactive');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_user')) {
            return;
        }

        Schema::table('tb_user', function (Blueprint $table) {
            if (Schema::hasIndex('tb_user', 'idx_user_qrcode_inactive')) {
                $table->dropUnique('idx_user_qrcode_inactive');
            }
            if (Schema::hasIndex('tb_user', 'idx_user_qrcode')) {
                $table->dropIndex('idx_user_qrcode');
            }
        });
    }
};
