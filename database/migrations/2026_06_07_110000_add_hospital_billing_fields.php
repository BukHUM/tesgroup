<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            return;
        }

        Schema::table('tb_hospital', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_hospital', 'billing_rate_amount')) {
                $table->decimal('billing_rate_amount', 15, 2)
                    ->nullable()
                    ->after('payment_type3')
                    ->comment('อัตราคิดเงิน (บาท/เที่ยว, บาท/กก. หรือ บาท/เดือน ตาม payment_type1)');
            }
            if (! Schema::hasColumn('tb_hospital', 'billing_monthly_cap_kg')) {
                $table->decimal('billing_monthly_cap_kg', 12, 2)
                    ->nullable()
                    ->after('billing_rate_amount')
                    ->comment('โควตาน้ำหนักสูงสุดต่อเดือน (กก.) สำหรับอัตราต่อกก.');
            }
            if (! Schema::hasColumn('tb_hospital', 'billing_note')) {
                $table->text('billing_note')
                    ->nullable()
                    ->after('billing_monthly_cap_kg')
                    ->comment('หมายเหตุกฎการคิดเงิน');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            return;
        }

        $drop = array_values(array_filter(
            ['billing_rate_amount', 'billing_monthly_cap_kg', 'billing_note'],
            fn (string $col) => Schema::hasColumn('tb_hospital', $col),
        ));

        if ($drop !== []) {
            Schema::table('tb_hospital', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }
    }
};
