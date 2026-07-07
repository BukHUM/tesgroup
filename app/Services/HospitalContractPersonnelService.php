<?php

namespace App\Services;

use App\Support\SchemaCache;

use App\Models\HospitalContract;
use App\Models\HospitalContractWorker;
use Illuminate\Support\Facades\DB;

class HospitalContractPersonnelService
{
    /**
     * @param  array<int, int>  $workersBySeq
     */
    public function persist(int $contractId, ?int $driverId, array $workersBySeq = []): void
    {
        if ($contractId <= 0 || ! SchemaCache::hasTable('tb_hospital_contract_worker')) {
            return;
        }

        $now = now();
        DB::table('tb_hospital_contract_worker')->where('contract_id', $contractId)->delete();

        $rows = [];
        if ($driverId !== null && $driverId > 0) {
            $rows[] = $this->row($contractId, $driverId, HospitalContractWorker::ROLE_DRIVER, 1, $now);
        }

        foreach ($workersBySeq as $seq => $userId) {
            $seq = (int) $seq;
            $userId = (int) $userId;
            if ($seq < 1 || $seq > 5 || $userId <= 0) {
                continue;
            }
            $rows[] = $this->row($contractId, $userId, HospitalContractWorker::ROLE_WORKER, $seq, $now);
        }

        if ($rows !== []) {
            DB::table('tb_hospital_contract_worker')->insert($rows);
        }
    }

    /**
     * @param  array{driver_id?: ?int, workers?: array<int, int>}|null  $payload
     */
    public function afterSave(HospitalContract $contract, ?array $payload = null): void
    {
        if ($payload === null) {
            return;
        }

        $this->persist(
            (int) $contract->id,
            $payload['driver_id'] ?? null,
            $payload['workers'] ?? [],
        );

        if (SchemaCache::hasColumn($contract->getTable(), 'driver_id')) {
            $contract->update(['driver_id' => $payload['driver_id']]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function row(int $contractId, int $userId, string $role, int $seq, $now): array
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
}
