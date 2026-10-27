<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_hospital_contract')) {
            return;
        }

        $this->backfillWorkers();
        $this->backfillTanks();

        $drop = array_values(array_filter(
            ['worker_id1', 'worker_id2', 'worker_id3', 'worker_id4', 'worker_id5', 'tank_ids'],
            fn (string $c) => Schema::hasColumn('tb_hospital_contract', $c),
        ));

        if ($drop !== []) {
            Schema::table('tb_hospital_contract', function (Blueprint $table) use ($drop) {
                $table->dropColumn($drop);
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_hospital_contract')) {
            return;
        }

        Schema::table('tb_hospital_contract', function (Blueprint $table) {
            foreach (range(1, 5) as $n) {
                $col = 'worker_id'.$n;
                if (! Schema::hasColumn('tb_hospital_contract', $col)) {
                    $table->unsignedBigInteger($col)->nullable();
                }
            }
            if (! Schema::hasColumn('tb_hospital_contract', 'tank_ids')) {
                $table->string('tank_ids', 255)->nullable();
            }
        });
    }

    private function backfillWorkers(): void
    {
        if (! Schema::hasTable('tb_hospital_contract_worker')) {
            return;
        }

        $cols = ['id'];
        $hasDriver = Schema::hasColumn('tb_hospital_contract', 'driver_id');
        if ($hasDriver) {
            $cols[] = 'driver_id';
        }
        foreach (range(1, 5) as $n) {
            if (Schema::hasColumn('tb_hospital_contract', 'worker_id'.$n)) {
                $cols[] = 'worker_id'.$n;
            }
        }

        $now = now();
        foreach (DB::table('tb_hospital_contract')->select($cols)->orderBy('id')->cursor() as $row) {
            $contractId = (int) $row->id;
            $inserts = [];

            $driverId = $hasDriver ? (int) ($row->driver_id ?? 0) : 0;
            if ($driverId > 0) {
                $inserts[] = $this->workerRow($contractId, $driverId, 'driver', 1, $now);
            }

            foreach (range(1, 5) as $seq) {
                $col = 'worker_id'.$seq;
                if (! property_exists($row, $col)) {
                    continue;
                }
                $uid = (int) ($row->{$col} ?? 0);
                if ($uid > 0) {
                    $inserts[] = $this->workerRow($contractId, $uid, 'worker', $seq, $now);
                }
            }

            if ($inserts !== []) {
                DB::table('tb_hospital_contract_worker')->insertOrIgnore($inserts);
            }
        }
    }

    private function backfillTanks(): void
    {
        if (! Schema::hasTable('tb_hospital_contract_tank')
            || ! Schema::hasColumn('tb_hospital_contract', 'tank_ids')
            || ! Schema::hasTable('tb_tank_qrcde')) {
            return;
        }

        $now = now();
        foreach (DB::table('tb_hospital_contract')
            ->whereNotNull('tank_ids')
            ->where('tank_ids', '!=', '')
            ->select('id', 'tank_ids')
            ->orderBy('id')
            ->cursor() as $row) {
            $contractId = (int) $row->id;
            $parts = array_values(array_filter(array_map('trim', explode(',', (string) $row->tank_ids))));
            $seq = 0;
            $inserts = [];

            foreach ($parts as $token) {
                $seq++;
                $qrId = $this->resolveQrId($token);
                if ($qrId === null) {
                    continue;
                }
                $inserts[] = [
                    'contract_id' => $contractId,
                    'qr_id' => $qrId,
                    'seq' => $seq,
                    'inactive' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($inserts !== []) {
                DB::table('tb_hospital_contract_tank')->insertOrIgnore($inserts);
            }
        }
    }

    private function resolveQrId(string $token): ?int
    {
        if ($token === '') {
            return null;
        }

        if (ctype_digit($token)) {
            $id = (int) $token;
            if (DB::table('tb_tank_qrcde')->where('id', $id)->exists()) {
                return $id;
            }
        }

        $row = DB::table('tb_tank_qrcde')
            ->where('tank_code', $token)
            ->orWhere('qrcode', $token)
            ->value('id');

        return $row !== null ? (int) $row : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function workerRow(int $contractId, int $userId, string $role, int $seq, $now): array
    {
        return [
            'contract_id' => $contractId,
            'user_id' => $userId,
            'role' => $role,
            'seq' => $seq,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
};
