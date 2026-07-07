<?php

namespace App\Services;

use App\Support\SchemaCache;

use App\Support\TransactionTankIds;
use Illuminate\Support\Facades\DB;

/**
 * Phase 3 — สร้าง tb_transaction_dtl จาก tank_ids (CSV) เมื่อยังไม่มีแถวรายละเอียด.
 */
class TransactionTankBackfillService
{
    /**
     * @return array{scanned: int, created: int, skipped: int, unresolved: int}
     */
    public function backfillTable(string $table, bool $dryRun = true, ?int $limit = null): array
    {
        if (! SchemaCache::hasTable($table) || ! SchemaCache::hasColumn($table, 'tank_ids')) {
            return ['scanned' => 0, 'created' => 0, 'skipped' => 0, 'unresolved' => 0];
        }

        $stats = ['scanned' => 0, 'created' => 0, 'skipped' => 0, 'unresolved' => 0];

        $query = DB::table($table)
            ->whereNotNull('tank_ids')
            ->where('tank_ids', '!=', '')
            ->orderBy('id');

        if ($limit !== null) {
            $query->limit($limit);
        }

        foreach ($query->cursor() as $row) {
            $stats['scanned']++;
            $result = $this->backfillRow((int) $row->id, (string) $row->tank_ids, (int) ($row->waste_type_id ?? 0), $dryRun);
            $stats['created'] += $result['created'];
            $stats['skipped'] += $result['skipped'];
            $stats['unresolved'] += $result['unresolved'];
        }

        return $stats;
    }

    /**
     * @return array{created: int, skipped: int, unresolved: int}
     */
    public function backfillRow(int $transactionId, string $tankIdsCsv, int $wasteTypeId, bool $dryRun = true): array
    {
        $result = ['created' => 0, 'skipped' => 0, 'unresolved' => 0];
        $tokens = TransactionTankIds::parse($tankIdsCsv);

        if ($tokens === []) {
            return $result;
        }

        $existingQrcodes = DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->pluck('qrcode')
            ->filter()
            ->map(fn ($q) => trim((string) $q))
            ->all();

        $seq = (int) DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->max('seq');

        foreach ($tokens as $token) {
            $tank = $this->resolveTank($token);

            if ($tank === null) {
                $result['unresolved']++;

                continue;
            }

            $qrcode = (string) ($tank->tank_code ?? $tank->qrcode ?? $token);

            if (in_array($qrcode, $existingQrcodes, true)) {
                $result['skipped']++;

                continue;
            }

            $seq++;

            if (! $dryRun) {
                DB::table('tb_transaction_dtl')->insert([
                    'transaction_id' => $transactionId,
                    'inactive' => 0,
                    'seq' => $seq,
                    'waste_type_id' => $wasteTypeId > 0 ? $wasteTypeId : 1,
                    'qr_id' => (int) $tank->id,
                    'tank_weight' => $tank->tank_weight ?? 0,
                    'waste_weight' => 0,
                    'tank_waste_weight' => $tank->tank_weight ?? 0,
                    'qrcode' => $qrcode,
                    'is_scan' => 'N',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $existingQrcodes[] = $qrcode;
            $result['created']++;
        }

        return $result;
    }

    private function resolveTank(string $token): ?object
    {
        if (ctype_digit($token)) {
            $byId = DB::table('tb_tank_qrcde')->where('id', (int) $token)->where('inactive', 0)->first();
            if ($byId) {
                return $byId;
            }
        }

        return DB::table('tb_tank_qrcde')
            ->where('inactive', 0)
            ->where(function ($q) use ($token) {
                $q->where('tank_code', $token)->orWhere('qrcode', $token);
            })
            ->first();
    }
}
