<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_billing_rule')) {
            Schema::create('tb_billing_rule', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->comment('ชื่อกฎ');
                $table->string('scope', 20)->default('global')->comment('global|route|hospital|contract');
                $table->unsignedBigInteger('hospital_id')->nullable()->comment('ขอบเขต รพ.');
                $table->unsignedBigInteger('route_parent_zone_id')->nullable()->comment('ขอบเขตสายงาน');
                $table->unsignedBigInteger('contract_id')->nullable()->comment('ขอบเขตสัญญา');
                $table->string('rate_type', 30)->nullable()->comment('per_trip|per_kg|monthly_flat — null=ใช้จาก รพ.');
                $table->decimal('rate_amount', 15, 2)->nullable()->comment('อัตรา override — null=ใช้จาก รพ.');
                $table->unsignedSmallInteger('sort_order')->default(100)->comment('ลำดับภายในขอบเขตเดียวกัน');
                $table->unsignedTinyInteger('inactive')->default(0);
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['scope', 'inactive', 'sort_order']);
                $table->index('hospital_id');
                $table->index('route_parent_zone_id');
            });
        }

        if (! Schema::hasTable('tb_billing_condition')) {
            Schema::create('tb_billing_condition', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('billing_rule_id');
                $table->string('condition_type', 40)->comment('require_completed|low_csat|require_min_qty|...');
                $table->json('params')->nullable()->comment('พารามิเตอร์เงื่อนไข');
                $table->decimal('deduction_amount', 15, 2)->nullable();
                $table->decimal('deduction_percent', 5, 2)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(10);
                $table->unsignedTinyInteger('inactive')->default(0);
                $table->timestamps();

                $table->index(['billing_rule_id', 'inactive', 'sort_order']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_billing_condition');
        Schema::dropIfExists('tb_billing_rule');
    }
};
