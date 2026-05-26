<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4 — พนักงาน/คนขับต่อรายการ (แทน worker_id1–5 + driver_id แบบ wide column).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_transaction_worker')) {
            return;
        }

        Schema::create('tb_transaction_worker', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id')->comment('รหัสหัวรายการ (live หรือ archive)');
            $table->unsignedBigInteger('user_id')->comment('รหัสผู้ใช้');
            $table->string('role', 20)->comment('driver|worker');
            $table->unsignedSmallInteger('seq')->default(1)->comment('ลำดับใน role เดียวกัน');
            $table->unsignedSmallInteger('inactive')->default(0);
            $table->timestamps();

            $table->unique(['transaction_id', 'role', 'seq'], 'uq_tx_worker_role_seq');
            $table->index(['user_id', 'transaction_id'], 'idx_tx_worker_user');
            $table->index(['transaction_id', 'inactive'], 'idx_tx_worker_transaction');
        });

        if (Schema::hasTable('tb_user')) {
            Schema::table('tb_transaction_worker', function (Blueprint $table) {
                $table->foreign('user_id', 'fk_tx_worker_user')
                    ->references('id')
                    ->on('tb_user')
                    ->restrictOnDelete();
            });
        }

        $this->backfillFromTable('tb_transaction');

        if (Schema::hasTable('tb_transaction_archive')) {
            $this->backfillFromTable('tb_transaction_archive');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_transaction_worker');
    }

    private function backfillFromTable(string $table): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $now = now();
        $rows = DB::table($table)->select([
            'id',
            'driver_id',
            'worker_id1',
            'worker_id2',
            'worker_id3',
            'worker_id4',
            'worker_id5',
        ])->orderBy('id')->cursor();

        foreach ($rows as $row) {
            $txId = (int) $row->id;
            $inserts = [];

            $driverId = (int) ($row->driver_id ?? 0);
            if ($driverId > 0) {
                $inserts[] = $this->row($txId, $driverId, 'driver', 1, $now);
            }

            foreach (range(1, 5) as $seq) {
                $col = 'worker_id'.$seq;
                $uid = (int) ($row->{$col} ?? 0);
                if ($uid > 0) {
                    $inserts[] = $this->row($txId, $uid, 'worker', $seq, $now);
                }
            }

            if ($inserts !== []) {
                DB::table('tb_transaction_worker')->insertOrIgnore($inserts);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function row(int $transactionId, int $userId, string $role, int $seq, $now): array
    {
        return [
            'transaction_id' => $transactionId,
            'user_id' => $userId,
            'role' => $role,
            'seq' => $seq,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
};
