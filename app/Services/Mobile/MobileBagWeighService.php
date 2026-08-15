<?php

namespace App\Services\Mobile;

use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionEditHistoryService;
use App\Support\GeoMaps;
use App\Support\SchemaCache;
use App\Support\TransactionCollectionMode;
use Illuminate\Support\Facades\DB;

class MobileBagWeighService
{
    public function __construct(
        private readonly MobileTankQrResolver $tanks,
        private readonly MobileTransactionDtlWriteService $dtlWrite,
        private readonly MobileHospitalBuiltListCache $listCache,
        private readonly MobileFactoryBuiltListCache $factoryListCache,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{ok: bool, message?: string, data?: list<array<string, mixed>>, bag_count?: int, total_weight_kg?: float}
     */
    public function save(
        Transaction $transaction,
        int $bagCount,
        float $totalWeightKg,
        int $updateBy,
        array $input = [],
        bool $replaceExisting = false,
    ): array {
        if (! TransactionCollectionMode::isBagOnly($transaction->tankcar)) {
            return ['ok' => false, 'message' => 'รายการนี้ไม่ใช่โหมดเก็บถุงติดเชื้อ (tankcar=N)'];
        }

        if ($bagCount < 1) {
            return ['ok' => false, 'message' => 'กรุณาระบุจำนวนถุงอย่างน้อย 1'];
        }

        if ($totalWeightKg <= 0) {
            return ['ok' => false, 'message' => 'กรุณาระบุน้ำหนักรวมมากกว่า 0'];
        }

        $tank = $this->tanks->findActiveByQrcode(TransactionCollectionMode::BAG_VIRTUAL_QRCODE);
        if ($tank === null) {
            $tank = $this->tanks->ensureActiveVirtualBagTank();
        }
        if ($tank === null) {
            return [
                'ok' => false,
                'message' => 'ไม่พบถังพิเศษ '.TransactionCollectionMode::BAG_VIRTUAL_QRCODE.' ในระบบ — ติดต่อผู้ดูแล',
            ];
        }

        $wasteTypeId = (int) ($transaction->waste_type_id ?? 0);
        if ($wasteTypeId <= 0) {
            return ['ok' => false, 'message' => 'รายการไม่มีประเภทขยะ'];
        }

        $replaceExisting = $replaceExisting
            || filter_var($input['replace_existing'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $transactionId = (int) $transaction->id;
        $now = now();
        $totalWeightKg = round($totalWeightKg, 2);
        $displayQrcode = TransactionCollectionMode::bagRoundLabel($bagCount);

        $history = app(TransactionEditHistoryService::class);
        $beforeRows = DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->get();
        $before = $history->sumDetailWeightsFromRows($beforeRows);
        $hadExistingWeights = ($before['sum_gross'] ?? 0) > 0.001 || ($before['sum_waste'] ?? 0) > 0.001;

        $coords = GeoMaps::fromInput($input);
        $geoColumns = [];
        if ($coords !== null) {
            if (SchemaCache::hasColumn('tb_transaction_dtl', 'latitude')) {
                $geoColumns['latitude'] = (string) $coords['lat'];
            }
            if (SchemaCache::hasColumn('tb_transaction_dtl', 'longitude')) {
                $geoColumns['longitude'] = (string) $coords['lng'];
            }
        }

        DB::transaction(function () use (
            $transactionId,
            $totalWeightKg,
            $wasteTypeId,
            $tank,
            $displayQrcode,
            $updateBy,
            $now,
            $geoColumns,
            $replaceExisting,
        ): void {
            if ($replaceExisting) {
                DB::table('tb_transaction_dtl')
                    ->where('transaction_id', $transactionId)
                    ->where('inactive', 0)
                    ->update([
                        'inactive' => 1,
                        'delete_at' => $now,
                        'update_by' => $updateBy,
                        'updated_at' => $now,
                    ]);
            }

            $nextSeq = (int) DB::table('tb_transaction_dtl')
                ->where('transaction_id', $transactionId)
                ->where('inactive', 0)
                ->max('seq');
            $seq = $nextSeq > 0 ? $nextSeq + 1 : 1;

            $row = [
                'transaction_id' => $transactionId,
                'inactive' => 0,
                'seq' => $seq,
                'waste_type_id' => $wasteTypeId,
                'qr_id' => (int) $tank->id,
                'tank_weight' => 0,
                'waste_weight' => $totalWeightKg,
                'tank_waste_weight' => $totalWeightKg,
                'is_scan' => 'N',
                'update_by' => $updateBy,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($this->dtlHasQrcodeColumn()) {
                $row['qrcode'] = $displayQrcode;
            }

            DB::table('tb_transaction_dtl')->insert(array_merge($row, $geoColumns));

            $totals = $this->activeBagTotals($transactionId);
            $txUpdate = [
                'qty' => $totals['bag_count'],
                'updated_at' => $now,
            ];
            if (SchemaCache::hasColumn('tb_transaction', 'update_by') && $updateBy > 0) {
                $txUpdate['update_by'] = $updateBy;
            }
            DB::table('tb_transaction')
                ->where('id', $transactionId)
                ->update($txUpdate);
        });

        $totals = $this->activeBagTotals($transactionId);

        if ($hadExistingWeights) {
            $history->recordWeightEdit($transaction, $before, [
                'sum_tank' => 0.0,
                'sum_waste' => $totals['total_weight_kg'],
                'sum_gross' => $totals['total_weight_kg'],
            ], $updateBy);
        }

        $this->listCache->forgetForUser($updateBy);
        $gateUser = User::query()->find($updateBy);
        $this->factoryListCache->forget($gateUser instanceof User ? $gateUser : null);

        return [
            'ok' => true,
            'message' => '',
            'data' => $this->dtlWrite->listRows($transactionId),
            'bag_count' => $totals['bag_count'],
            'total_weight_kg' => $totals['total_weight_kg'],
        ];
    }

    /**
     * @return array{bag_count: int, total_weight_kg: float}
     */
    public function activeBagTotals(int $transactionId): array
    {
        $select = ['waste_weight', 'tank_waste_weight'];
        $hasQrcode = $this->dtlHasQrcodeColumn();
        if ($hasQrcode) {
            array_unshift($select, 'qrcode');
        }

        $rows = DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->orderBy('seq')
            ->get($select);

        $bagCount = 0;
        $weight = 0.0;
        foreach ($rows as $row) {
            if ($hasQrcode) {
                $fromLabel = TransactionCollectionMode::bagCountFromLabel(
                    (string) ($row->qrcode ?? ''),
                );
                $bagCount += $fromLabel > 0 ? $fromLabel : 1;
            } else {
                $bagCount += 1;
            }
            $lineKg = (float) ($row->waste_weight ?? $row->tank_waste_weight ?? 0);
            $weight += $lineKg;
        }

        return [
            'bag_count' => $bagCount,
            'total_weight_kg' => round($weight, 2),
        ];
    }

    private function dtlHasQrcodeColumn(): bool
    {
        return SchemaCache::hasColumn('tb_transaction_dtl', 'qrcode');
    }
}
