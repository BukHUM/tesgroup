<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Archive copies of transaction tables + UNION ALL views for reporting.
     */
    public function up(): void
    {
        if (! Schema::hasTable('tb_transaction')) {
            return;
        }

        DB::statement('CREATE TABLE IF NOT EXISTS tb_transaction_archive LIKE tb_transaction');
        DB::statement('CREATE TABLE IF NOT EXISTS tb_transaction_dtl_archive LIKE tb_transaction_dtl');
        DB::statement('CREATE TABLE IF NOT EXISTS tb_transaction_sign_archive LIKE tb_transaction_sign');
        if (Schema::hasTable('tb_transaction_emp')) {
            DB::statement('CREATE TABLE IF NOT EXISTS tb_transaction_emp_archive LIKE tb_transaction_emp');
        }

        DB::statement('DROP VIEW IF EXISTS vw_transaction_all');
        DB::statement('DROP VIEW IF EXISTS vw_transaction_dtl_all');
        DB::statement('DROP VIEW IF EXISTS vw_transaction_sign_all');
        if (Schema::hasTable('tb_transaction_emp')) {
            DB::statement('DROP VIEW IF EXISTS vw_transaction_emp_all');
        }

        DB::statement('
            CREATE VIEW vw_transaction_all AS
            SELECT * FROM tb_transaction
            UNION ALL
            SELECT * FROM tb_transaction_archive
        ');

        DB::statement('
            CREATE VIEW vw_transaction_dtl_all AS
            SELECT * FROM tb_transaction_dtl
            UNION ALL
            SELECT * FROM tb_transaction_dtl_archive
        ');

        DB::statement('
            CREATE VIEW vw_transaction_sign_all AS
            SELECT * FROM tb_transaction_sign
            UNION ALL
            SELECT * FROM tb_transaction_sign_archive
        ');

        if (Schema::hasTable('tb_transaction_emp')) {
            DB::statement('
                CREATE VIEW vw_transaction_emp_all AS
                SELECT * FROM tb_transaction_emp
                UNION ALL
                SELECT * FROM tb_transaction_emp_archive
            ');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS vw_transaction_all');
        DB::statement('DROP VIEW IF EXISTS vw_transaction_dtl_all');
        DB::statement('DROP VIEW IF EXISTS vw_transaction_sign_all');
        DB::statement('DROP VIEW IF EXISTS vw_transaction_emp_all');

        Schema::dropIfExists('tb_transaction_archive');
        Schema::dropIfExists('tb_transaction_dtl_archive');
        Schema::dropIfExists('tb_transaction_sign_archive');
        Schema::dropIfExists('tb_transaction_emp_archive');
    }
};
