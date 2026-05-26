<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 7 (รอบ 2) — ลบคอลัมน์อีเมล wide บน tb_hospital (ใช้ tb_hospital_email แล้ว).
 */
return new class extends Migration
{
    /** @var list<string> */
    private const EMAIL_COLUMNS = [
        'email011',
        'email012',
        'email02',
        'email03',
        'email04',
        'email05',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            return;
        }

        $toDrop = array_values(array_filter(
            self::EMAIL_COLUMNS,
            fn (string $col) => Schema::hasColumn('tb_hospital', $col),
        ));

        if ($toDrop === []) {
            return;
        }

        Schema::table('tb_hospital', function (Blueprint $table) use ($toDrop) {
            $table->dropColumn($toDrop);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            return;
        }

        Schema::table('tb_hospital', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_hospital', 'email011')) {
                $table->string('email011', 255)->nullable();
            }
            if (! Schema::hasColumn('tb_hospital', 'email012')) {
                $table->string('email012', 255)->nullable();
            }
            foreach (['email02', 'email03', 'email04', 'email05'] as $col) {
                if (! Schema::hasColumn('tb_hospital', $col)) {
                    $table->string($col, 255)->nullable();
                }
            }
        });
    }
};
