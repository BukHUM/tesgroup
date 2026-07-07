<?php

namespace App\Services;

use App\Support\SchemaCache;

use App\Models\HospitalContract;
use App\Support\TransactionTankIds;
use Illuminate\Support\Facades\DB;

class HospitalContractTankService
{
    public function afterSave(HospitalContract $contract, ?string $tankIdsCsv): void
    {
        if (! SchemaCache::hasTable('tb_hospital_contract_tank') || (int) $contract->id <= 0) {
            return;
        }

        $contractId = (int) $contract->id;
        DB::table('tb_hospital_contract_tank')->where('contract_id', $contractId)->delete();

        $tokens = TransactionTankIds::parse($tankIdsCsv ?? '');
        if ($tokens === []) {
            return;
        }

        $now = now();
        $seq = 0;
        $rows = [];

        foreach ($tokens as $token) {
            $qrId = $this->resolveQrId($token);
            if ($qrId === null) {
                continue;
            }
            $seq++;
            $rows[] = [
                'contract_id' => $contractId,
                'qr_id' => $qrId,
                'seq' => $seq,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('tb_hospital_contract_tank')->insert($rows);
        }
    }

    private function resolveQrId(string $token): ?int
    {
        if ($token === '' || ! SchemaCache::hasTable('tb_tank_qrcde')) {
            return null;
        }

        if (ctype_digit($token)) {
            $id = (int) $token;
            if (DB::table('tb_tank_qrcde')->where('id', $id)->exists()) {
                return $id;
            }
        }

        $id = DB::table('tb_tank_qrcde')
            ->where('tank_code', $token)
            ->orWhere('qrcode', $token)
            ->value('id');

        return $id !== null ? (int) $id : null;
    }
}
