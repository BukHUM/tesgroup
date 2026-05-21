<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_transaction', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_transaction', 'recurrence_series_id')) {
                $table->string('recurrence_series_id', 36)->nullable()->after('ref_transaction_id');
                $table->unsignedSmallInteger('recurrence_index')->default(0)->after('recurrence_series_id');
                $table->index(['recurrence_series_id', 'recurrence_index'], 'tb_transaction_recurrence_series_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tb_transaction', function (Blueprint $table) {
            if (Schema::hasColumn('tb_transaction', 'recurrence_series_id')) {
                $table->dropIndex('tb_transaction_recurrence_series_idx');
                $table->dropColumn(['recurrence_series_id', 'recurrence_index']);
            }
        });
    }
};
