<?php

namespace App\Services\Portal;

use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Services\Mobile\TransactionCollectionPhotoService;
use App\Services\Mobile\TransactionCustomerConfirmationService;
use App\Support\PortalSyncState;
use App\Support\TransactionCollectionMode;
use Illuminate\Support\Facades\DB;

class PortalCollectionConfirmPresenter
{
    public function __construct(
        private readonly TransactionCollectionPhotoService $photos,
        private readonly TransactionCustomerConfirmationService $confirmation,
    ) {}

    /**
     * @return array{
     *     status: array<string, mixed>,
     *     portal_sync_state: string,
     *     portal_sync_label: string,
     *     evidence_checklist: array{weights_complete: bool, photos_complete: bool, pin_active: bool},
     *     is_bag_mode: bool,
     *     bag_count: int,
     *     weights: list<array<string, mixed>>,
     *     photos: list<array<string, mixed>>,
     *     total_kg: float
     * }
     */
    public function forTransaction(Transaction $transaction): array
    {
        $transactionId = (int) $transaction->id;
        $isBag = TransactionCollectionMode::isBagOnly($transaction->tankcar);
        $status = $this->confirmation->statusForTransaction($transactionId);
        $totalKg = $this->totalKg($transactionId);
        $portalSyncState = PortalSyncState::resolve($transaction, $status, $totalKg);

        return [
            'status' => $status,
            'portal_sync_state' => $portalSyncState,
            'portal_sync_label' => PortalSyncState::customerLabelForTransaction($transaction, $portalSyncState),
            'show_evidence_workflow' => PortalSyncState::shouldShowEvidenceWorkflow($transaction, $portalSyncState),
            'detail_banner' => PortalSyncState::detailBannerForTransaction($transaction, $portalSyncState),
            'evidence_checklist' => PortalSyncState::evidenceChecklist($status, $totalKg),
            'is_bag_mode' => $isBag,
            'bag_count' => $isBag ? (int) ($transaction->qty ?? 0) : 0,
            'weights' => $this->weightLines($transaction),
            'photos' => $this->photos->listWithPublicUrls($transactionId),
            'total_kg' => $totalKg,
        ];
    }

    /**
     * @param  array<int, int>  $transactionIds
     * @return array<int, string>
     */
    public function batchPortalSyncStates(array $transactionIds): array
    {
        $transactionIds = array_values(array_unique(array_filter(array_map('intval', $transactionIds))));
        if ($transactionIds === []) {
            return [];
        }

        $transactions = Transaction::query()
            ->whereIn('id', $transactionIds)
            ->where('inactive', 0)
            ->get()
            ->keyBy('id');

        $statuses = $this->confirmation->batchReadOnlyStatusForTransactions($transactionIds);
        $totalKgs = $this->batchTotalKg($transactionIds);

        $out = [];
        foreach ($transactionIds as $id) {
            $transaction = $transactions->get($id);
            if (! $transaction instanceof Transaction) {
                continue;
            }
            $status = $statuses[$id] ?? [
                'photos_complete' => false,
                'confirmed' => false,
                'pin_active' => false,
            ];
            $totalKg = (float) ($totalKgs[$id] ?? 0);
            $out[$id] = PortalSyncState::resolve($transaction, $status, $totalKg);
        }

        return $out;
    }

    /**
     * @param  array<int, int>  $transactionIds
     * @return array<int, float>
     */
    private function batchTotalKg(array $transactionIds): array
    {
        if ($transactionIds === []) {
            return [];
        }

        return DB::table('tb_transaction_dtl')
            ->whereIn('transaction_id', $transactionIds)
            ->where('inactive', 0)
            ->groupBy('transaction_id')
            ->selectRaw('transaction_id, SUM(tank_waste_weight) as total_kg')
            ->pluck('total_kg', 'transaction_id')
            ->map(fn ($value) => (float) $value)
            ->all();
    }

    /**
     * @param  array<int, int>  $transactionIds
     * @return array<int, bool>
     */
    public function batchAwaitingCustomerConfirm(array $transactionIds): array
    {
        $transactionIds = array_values(array_unique(array_filter(array_map('intval', $transactionIds))));
        if ($transactionIds === []) {
            return [];
        }

        $rows = DB::table('tb_transaction as t')
            ->join('tb_hospital as h', 'h.id', '=', 't.hospital_id')
            ->leftJoin('tb_transaction_customer_confirmation as c', 'c.transaction_id', '=', 't.id')
            ->whereIn('t.id', $transactionIds)
            ->where('t.inactive', 0)
            ->whereNotNull('t.checked_in_at')
            ->whereNull('t.hospital_checked_out_at')
            ->whereNotNull('h.customer_confirm_pin_hash')
            ->where(function ($query) {
                $query->whereNull('c.confirmed_at')
                    ->whereNull('t.customer_confirmed_at');
            })
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('tb_transaction_collection_photo as p')
                    ->whereColumn('p.transaction_id', 't.id')
                    ->where('p.inactive', 0);
            })
            ->pluck('t.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $awaiting = array_fill_keys($rows, true);
        $out = [];
        foreach ($transactionIds as $id) {
            $out[$id] = isset($awaiting[$id]);
        }

        return $out;
    }

    public function countAwaitingForHospital(int $hospitalId): int
    {
        if ($hospitalId < 1) {
            return 0;
        }

        return (int) DB::table('tb_transaction as t')
            ->join('tb_hospital as h', 'h.id', '=', 't.hospital_id')
            ->leftJoin('tb_transaction_customer_confirmation as c', 'c.transaction_id', '=', 't.id')
            ->where('t.hospital_id', $hospitalId)
            ->where('t.inactive', 0)
            ->whereNotNull('t.checked_in_at')
            ->whereNull('t.hospital_checked_out_at')
            ->whereNotNull('h.customer_confirm_pin_hash')
            ->where(function ($query) {
                $query->whereNull('c.confirmed_at')
                    ->whereNull('t.customer_confirmed_at');
            })
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('tb_transaction_collection_photo as p')
                    ->whereColumn('p.transaction_id', 't.id')
                    ->where('p.inactive', 0);
            })
            ->count();
    }

    /**
     * @return list<array{tank_code: string, tank_weight: float, waste_weight: float, tank_waste_weight: float}>
     */
    private function weightLines(Transaction $transaction): array
    {
        if (TransactionCollectionMode::isBagOnly($transaction->tankcar)) {
            $total = $this->totalKg((int) $transaction->id);
            $bagCount = (int) ($transaction->qty ?? 0);

            return [[
                'tank_code' => TransactionCollectionMode::BAG_DISPLAY_LABEL,
                'bag_count' => $bagCount,
                'tank_weight' => 0.0,
                'waste_weight' => $total,
                'tank_waste_weight' => $total,
            ]];
        }

        return TransactionDtl::query()
            ->where('transaction_id', $transaction->id)
            ->where('inactive', 0)
            ->with('tank:id,qrcode,tank_code')
            ->orderBy('seq')
            ->orderBy('id')
            ->get()
            ->map(function (TransactionDtl $detail) {
                $tankCode = $detail->displayQrcode();

                return [
                    'tank_code' => $tankCode !== null && $tankCode !== '' ? $tankCode : ('รายการ #'.$detail->id),
                    'tank_weight' => (float) $detail->tank_weight,
                    'waste_weight' => (float) $detail->waste_weight,
                    'tank_waste_weight' => (float) $detail->tank_waste_weight,
                ];
            })
            ->values()
            ->all();
    }

    private function totalKg(int $transactionId): float
    {
        return (float) (DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->sum('tank_waste_weight') ?? 0);
    }
}
