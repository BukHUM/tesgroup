<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_feedback_tickets') || ! Schema::hasColumn('tb_feedback_tickets', 'type')) {
            return;
        }

        DB::statement('ALTER TABLE tb_feedback_tickets MODIFY type VARCHAR(64) NOT NULL COMMENT \'bug|feature|customer_satisfaction\'');
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_feedback_tickets')) {
            return;
        }

        DB::statement('ALTER TABLE tb_feedback_tickets MODIFY type VARCHAR(20) NOT NULL COMMENT \'bug|feature\'');
    }
};
