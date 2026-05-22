<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('tb_transaction_entry_template');
    }

    public function down(): void
    {
        // คืนตารางได้จาก migration 2026_05_15_140000_create_tb_transaction_entry_template_table
    }
};
