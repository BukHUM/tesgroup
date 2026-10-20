<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_transaction') || ! Schema::hasColumn('tb_transaction', 'factory_id')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE tb_transaction MODIFY factory_id BIGINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_transaction') || ! Schema::hasColumn('tb_transaction', 'factory_id')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('UPDATE tb_transaction SET factory_id = 0 WHERE factory_id IS NULL');
            DB::statement('ALTER TABLE tb_transaction MODIFY factory_id BIGINT UNSIGNED NOT NULL');
        }
    }
};
