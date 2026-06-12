<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_transaction') || Schema::hasColumn('tb_transaction', 'factory_checked_in_at')) {
            return;
        }

        Schema::table('tb_transaction', function (Blueprint $table) {
            $table->dateTime('factory_checked_in_at')->nullable()->after('hospital_checked_out_at');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_transaction') || ! Schema::hasColumn('tb_transaction', 'factory_checked_in_at')) {
            return;
        }

        Schema::table('tb_transaction', function (Blueprint $table) {
            $table->dropColumn('factory_checked_in_at');
        });
    }
};
