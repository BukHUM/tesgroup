<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE tb_transaction_sign MODIFY sign_image LONGTEXT NULL');
        }

        Schema::table('tb_transaction_sign', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_transaction_sign', 'sign_type')) {
                $table->string('sign_type', 10)->nullable()->after('sign_name')->comment('tes|hos|fac');
            }
        });

        if ($driver === 'mysql' && Schema::hasTable('tb_transaction_sign_archive')) {
            DB::statement('ALTER TABLE tb_transaction_sign_archive MODIFY sign_image LONGTEXT NULL');
            Schema::table('tb_transaction_sign_archive', function (Blueprint $table) {
                if (! Schema::hasColumn('tb_transaction_sign_archive', 'sign_type')) {
                    $table->string('sign_type', 10)->nullable()->after('sign_name');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('tb_transaction_sign', function (Blueprint $table) {
            if (Schema::hasColumn('tb_transaction_sign', 'sign_type')) {
                $table->dropColumn('sign_type');
            }
        });

        if (Schema::hasTable('tb_transaction_sign_archive')) {
            Schema::table('tb_transaction_sign_archive', function (Blueprint $table) {
                if (Schema::hasColumn('tb_transaction_sign_archive', 'sign_type')) {
                    $table->dropColumn('sign_type');
                }
            });
        }

        // sign_image revert to VARCHAR(255) omitted — risky if large data exists
    }
};
