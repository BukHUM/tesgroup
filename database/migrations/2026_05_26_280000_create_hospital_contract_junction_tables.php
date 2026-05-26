<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 ต่อ — พนักงาน/ถังต่อสัญญา รพ. (แทน worker_id1–5 + tank_ids CSV).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_hospital_contract_worker')) {
            Schema::create('tb_hospital_contract_worker', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('contract_id');
                $table->unsignedBigInteger('user_id');
                $table->string('role', 20);
                $table->unsignedSmallInteger('seq')->default(1);
                $table->unsignedSmallInteger('inactive')->default(0);
                $table->timestamps();

                $table->unique(['contract_id', 'role', 'seq'], 'uq_hc_worker_role_seq');
                $table->index(['contract_id', 'inactive'], 'idx_hc_worker_contract');
            });
        }

        if (! Schema::hasTable('tb_hospital_contract_tank')) {
            Schema::create('tb_hospital_contract_tank', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('contract_id');
                $table->unsignedBigInteger('qr_id')->nullable();
                $table->unsignedSmallInteger('seq')->default(1);
                $table->unsignedSmallInteger('inactive')->default(0);
                $table->timestamps();

                $table->index(['contract_id', 'inactive'], 'idx_hc_tank_contract');
            });
        }

        if (Schema::hasTable('tb_hospital_contract_worker') && Schema::hasTable('tb_user')) {
            Schema::table('tb_hospital_contract_worker', function (Blueprint $table) {
                $table->foreign('user_id', 'fk_hc_worker_user')
                    ->references('id')->on('tb_user')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_hospital_contract_tank');
        Schema::dropIfExists('tb_hospital_contract_worker');
    }
};
