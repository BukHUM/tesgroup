<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['tb_transaction', 'tb_transaction_archive'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'route_parent_zone_id')) {
                continue;
            }
            if (Schema::hasIndex($table, 'idx_transaction_route_date')) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->index(['route_parent_zone_id', 'doc_date'], 'idx_transaction_route_date');
            });
        }

        if (! Schema::hasTable('tb_report_weight_daily')) {
            Schema::create('tb_report_weight_daily', function (Blueprint $table) {
                $table->id();
                $table->date('doc_date');
                $table->unsignedBigInteger('hospital_id')->nullable()->index();
                $table->unsignedBigInteger('route_parent_zone_id')->nullable()->index();
                $table->unsignedBigInteger('waste_type_id')->nullable()->index();
                $table->string('route_code', 32)->nullable();
                $table->string('hospital_code', 64)->nullable();
                $table->string('hospital_name', 255)->nullable();
                $table->string('waste_name', 255)->nullable();
                $table->decimal('tank_weight', 14, 2)->default(0);
                $table->decimal('waste_weight', 14, 2)->default(0);
                $table->decimal('total_weight', 14, 2)->default(0);
                $table->unsignedInteger('txn_count')->default(0);
                $table->unsignedInteger('tank_count')->default(0);
                $table->timestamps();

                $table->unique(
                    ['doc_date', 'hospital_id', 'route_parent_zone_id', 'waste_type_id'],
                    'uq_report_weight_daily_dims'
                );
                $table->index(['doc_date', 'hospital_id'], 'idx_report_weight_daily_date_hospital');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_report_weight_daily');

        foreach (['tb_transaction', 'tb_transaction_archive'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasIndex($table, 'idx_transaction_route_date')) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropIndex('idx_transaction_route_date');
            });
        }
    }
};
