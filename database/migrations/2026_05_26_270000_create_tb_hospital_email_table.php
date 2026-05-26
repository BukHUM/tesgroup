<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 5.3 — อีเมลโรงพยาบาลแบบหลายแถว (แทน email011…email05 wide columns).
 */
return new class extends Migration
{
    /** @var array<string, array{label: string, is_primary: bool}> */
    private const LEGACY_COLUMNS = [
        'email011' => ['label' => 'primary', 'is_primary' => true],
        'email012' => ['label' => 'backup', 'is_primary' => false],
        'email02' => ['label' => 'extra_1', 'is_primary' => false],
        'email03' => ['label' => 'extra_2', 'is_primary' => false],
        'email04' => ['label' => 'extra_3', 'is_primary' => false],
        'email05' => ['label' => 'extra_4', 'is_primary' => false],
    ];

    public function up(): void
    {
        if (Schema::hasTable('tb_hospital_email')) {
            return;
        }

        Schema::create('tb_hospital_email', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hospital_id');
            $table->string('email', 255);
            $table->string('label', 50)->comment('primary|backup|extra_1…');
            $table->unsignedTinyInteger('is_primary')->default(0);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();

            $table->unique(['hospital_id', 'label'], 'uq_hospital_email_label');
            $table->index(['hospital_id', 'inactive'], 'idx_hospital_email_hospital');
            $table->index(['email'], 'idx_hospital_email_email');
        });

        if (Schema::hasTable('tb_hospital')) {
            Schema::table('tb_hospital_email', function (Blueprint $table) {
                $table->foreign('hospital_id', 'fk_hospital_email_hospital')
                    ->references('id')
                    ->on('tb_hospital')
                    ->cascadeOnDelete();
            });
        }

        $this->backfillFromLegacyColumns();
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_hospital_email');
    }

    private function backfillFromLegacyColumns(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            return;
        }

        $columns = array_keys(self::LEGACY_COLUMNS);
        $select = array_merge(['id'], $columns);
        $now = now();

        DB::table('tb_hospital')->select($select)->orderBy('id')->chunk(500, function ($rows) use ($now) {
            $inserts = [];
            foreach ($rows as $row) {
                $hospitalId = (int) $row->id;
                foreach (self::LEGACY_COLUMNS as $column => $meta) {
                    $email = trim((string) ($row->{$column} ?? ''));
                    if ($email === '') {
                        continue;
                    }
                    $inserts[] = [
                        'hospital_id' => $hospitalId,
                        'email' => $email,
                        'label' => $meta['label'],
                        'is_primary' => $meta['is_primary'] ? 1 : 0,
                        'inactive' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            if ($inserts !== []) {
                DB::table('tb_hospital_email')->insertOrIgnore($inserts);
            }
        });
    }
};
