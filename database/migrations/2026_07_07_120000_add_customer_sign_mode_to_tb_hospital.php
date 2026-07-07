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
            if (! Schema::hasColumn('tb_hospital', 'customer_sign_mode')) {
                $table->string('customer_sign_mode', 20)
                    ->nullable()
                    ->comment('inherit|signature|pin|none — override global mobile_sign_mode_customer');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            return;
        }

        Schema::table('tb_hospital', function (Blueprint $table) {
            if (Schema::hasColumn('tb_hospital', 'customer_sign_mode')) {
                $table->dropColumn('customer_sign_mode');
            }
        });
    }
};
