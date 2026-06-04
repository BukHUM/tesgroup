<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tables required by legacy mobile API endpoints (P3.4).
 * Safe to run when tables already exist on production (skip create).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_transaction_emp')) {
            Schema::create('tb_transaction_emp', function (Blueprint $table) {
                $table->id();
                $table->smallInteger('inactive')->default(0);
                $table->unsignedBigInteger('tn_id')->comment('transaction id');
                $table->unsignedBigInteger('qr_id')->default(0);
                $table->string('qr', 50);
                $table->string('dt_group', 15);
                $table->unsignedBigInteger('update_by')->nullable();
                $table->timestamps();
                $table->string('latitude', 25)->nullable();
                $table->string('longitude', 25)->nullable();
                $table->text('chk_address')->nullable();
                $table->index(['tn_id', 'inactive']);
                $table->index(['dt_group', 'inactive']);
            });
        }

        if (! Schema::hasTable('tb_tank_no_scan')) {
            Schema::create('tb_tank_no_scan', function (Blueprint $table) {
                $table->id();
                $table->smallInteger('inactive')->default(0);
                $table->unsignedBigInteger('qr_id')->default(0);
                $table->string('qr', 50);
                $table->bigInteger('tn_id')->default(-1);
                $table->string('dt_group', 15)->default('car');
                $table->unsignedBigInteger('group_id')->default(0);
                $table->decimal('tank_weight', 10, 2)->default(0);
                $table->string('newscan', 1)->default('1');
                $table->string('onsite', 50)->nullable();
                $table->unsignedBigInteger('fac_id')->nullable();
                $table->string('latitude', 25)->nullable();
                $table->string('longitude', 25)->nullable();
                $table->unsignedBigInteger('update_by')->nullable();
                $table->timestamps();
                $table->index(['tn_id', 'dt_group', 'inactive']);
                $table->index(['group_id', 'dt_group', 'inactive']);
            });
        }

        if (! Schema::hasTable('tb_first_weight')) {
            Schema::create('tb_first_weight', function (Blueprint $table) {
                $table->id();
                $table->smallInteger('inactive')->default(0);
                $table->unsignedBigInteger('hospital_id');
                $table->unsignedBigInteger('qr_id')->default(0);
                $table->string('qrcode', 50);
                $table->decimal('tank_weight', 10, 2)->default(0);
                $table->string('onsite', 50)->nullable();
                $table->string('bin_number', 20)->nullable();
                $table->string('latitude', 25)->nullable();
                $table->string('longitude', 25)->nullable();
                $table->unsignedBigInteger('update_by')->nullable();
                $table->timestamps();
                $table->index(['hospital_id', 'onsite', 'inactive']);
            });
        }

        if (! Schema::hasTable('tb_damage')) {
            Schema::create('tb_damage', function (Blueprint $table) {
                $table->id();
                $table->smallInteger('inactive')->default(0);
                $table->unsignedBigInteger('qr_id')->default(0);
                $table->string('qrcode', 50);
                $table->decimal('tank_weight', 10, 2)->default(0);
                $table->string('status', 20)->default('1');
                $table->unsignedBigInteger('update_by')->nullable();
                $table->timestamps();
                $table->index(['inactive', 'status']);
            });
        }

        if (! Schema::hasTable('tb_damage_image')) {
            Schema::create('tb_damage_image', function (Blueprint $table) {
                $table->id();
                $table->smallInteger('inactive')->default(0);
                $table->string('qrcode', 50);
                $table->unsignedTinyInteger('slot_no');
                $table->string('file_name', 255);
                $table->timestamps();
                $table->unique(['qrcode', 'slot_no', 'inactive']);
            });
        }

        if (! Schema::hasTable('tb_request_change')) {
            Schema::create('tb_request_change', function (Blueprint $table) {
                $table->id();
                $table->smallInteger('inactive')->default(0);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('data_id', 50)->nullable();
                $table->string('data_type', 20)->nullable();
                $table->string('data_name', 255)->nullable();
                $table->string('qrcode', 50)->nullable();
                $table->unsignedBigInteger('update_by')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'inactive']);
            });
        }

        if (! Schema::hasTable('tb_local_storage')) {
            Schema::create('tb_local_storage', function (Blueprint $table) {
                $table->id();
                $table->smallInteger('inactive')->default(0);
                $table->unsignedBigInteger('user_id');
                $table->longText('data')->nullable();
                $table->timestamps();
                $table->unique('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_local_storage');
        Schema::dropIfExists('tb_request_change');
        Schema::dropIfExists('tb_damage_image');
        Schema::dropIfExists('tb_damage');
        Schema::dropIfExists('tb_first_weight');
        Schema::dropIfExists('tb_tank_no_scan');
        Schema::dropIfExists('tb_transaction_emp');
    }
};
