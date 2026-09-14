<?php

namespace App\Services\Portal;

use App\Models\Transaction;
use App\Models\TransactionCollectionPhoto;
use App\Models\TransactionDtl;
use App\Services\Mobile\TransactionCollectionPhotoService;
use App\Services\Mobile\TransactionCustomerConfirmationService;
use App\Support\GeoMaps;
use App\Support\PortalSyncState;
use App\Support\SchemaCache;
use App\Support\TransactionCollectionMode;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PortalCollectionConfirmPresenter
{
    public function __construct(
        private readonly TransactionCollectionPhotoService $photos,
        private readonly TransactionCustomerConfirmationService $confirmation,
        private readonly CustomerPortalQueryService $portalQuery,
    ) {}

    /**
     * @return array{
     *     status: array<string, mixed>,
     *     portal_sync_state: string,
     *     portal_sync_label: string,
     *     evidence_checklist: array{weights_complete: bool, photos_complete: bool, pin_configured: bool, pin_ready: bool},
     *     evidence_steps: list<array<string, mixed>>,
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
        $portalDeferred = ($status['portal_deferred'] ?? false) === true;
        $portalSyncState = PortalSyncState::resolve($transaction, $status, $totalKg);
        $evidenceTimestamps = $this->evidenceTimestamps($transactionId, $status, $totalKg);
        $evidenceLocations = $this->evidenceLocations($transactionId, $status, $totalKg);
        $evidenceSteps = PortalSyncState::evidenceWorkflowSteps(
            $status,
            $totalKg,
            array_merge($evidenceTimestamps, $evidenceLocations),
        );
        $evidenceSteps = $this->enrichConfirmedStep($transaction, $evidenceSteps, $status);

        return [
            'status' => $status,
            'portal_sync_state' => $portalSyncState,
            'portal_sync_label' => PortalSyncState::customerLabelForTransaction($transaction, $portalSyncState, $portalDeferred),
            'show_evidence_workflow' => PortalSyncState::shouldShowEvidenceWorkflow($transaction, $portalSyncState),
            'detail_banner' => PortalSyncState::detailBannerForTransaction($transaction, $portalSyncState, $portalDeferred),
            'evidence_checklist' => PortalSyncState::evidenceChecklist($status, $totalKg),
            'evidence_steps' => $evidenceSteps,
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
    public function batchPortalDeferredFlags(array $transactionIds): array
    {
        $transactionIds = array_values(array_unique(array_filter(array_map('intval', $transactionIds))));
        if ($transactionIds === []) {
            return [];
        }

        $statuses = $this->confirmation->batchReadOnlyStatusForTransactions($transactionIds);
        $out = [];
        foreach ($transactionIds as $id) {
            $out[$id] = (($statuses[$id]['portal_deferred'] ?? false) === true);
        }

        return $out;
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

    /**
     * @param  array<string, mixed>  $status
     * @return array{weights_at: ?string, photos_at: ?string, pin_ready_at: ?string, confirmed_at: ?string}
     */
    private function evidenceTimestamps(int $transactionId, array $status, float $totalKg): array
    {
        $weightsAt = $this->weightsCompletedAt($transactionId);
        $photosAt = $this->photosCompletedAt($transactionId);
        $pinConfigured = ($status['pin_active'] ?? false) === true;
        $weightsComplete = $totalKg > 0;
        $photosComplete = ($status['photos_complete'] ?? false) === true;

        $pinReadyAt = null;
        if ($weightsComplete && $photosComplete && $pinConfigured) {
            $pinReadyAt = $this->latestIsoTimestamp([$weightsAt, $photosAt]);
        }

        return [
            'weights_at' => $weightsAt,
            'photos_at' => $photosAt,
            'pin_ready_at' => $pinReadyAt,
            'confirmed_at' => isset($status['confirmed_at']) ? (string) $status['confirmed_at'] : null,
        ];
    }

    private function weightsCompletedAt(int $transactionId): ?string
    {
        $timestamp = DB::table('tb_transaction_dtl')
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->where('tank_waste_weight', '>', 0)
            ->max('updated_at');

        if ($timestamp === null) {
            return null;
        }

        return Carbon::parse((string) $timestamp)->toIso8601String();
    }

    private function photosCompletedAt(int $transactionId): ?string
    {
        $required = TransactionCollectionPhotoService::MIN_PHOTOS_REQUIRED;
        $photos = TransactionCollectionPhoto::query()
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->orderBy('id')
            ->limit($required)
            ->get(['taken_at', 'created_at']);

        if ($photos->count() < $required) {
            return null;
        }

        $lastPhoto = $photos->last();
        if (! $lastPhoto instanceof TransactionCollectionPhoto) {
            return null;
        }

        $at = $lastPhoto->taken_at ?? $lastPhoto->created_at;

        return $at?->toIso8601String();
    }

    /**
     * @param  array<string, mixed>  $status
     * @return array{
     *     weights_location?: ?array{lat: float, lng: float, label: string, maps_url: string},
     *     photos_location?: ?array{lat: float, lng: float, label: string, maps_url: string},
     *     pin_ready_location?: ?array{lat: float, lng: float, label: string, maps_url: string},
     *     confirmed_location?: ?array{lat: float, lng: float, label: string, maps_url: string}
     * }
     */
    private function evidenceLocations(int $transactionId, array $status, float $totalKg): array
    {
        $weightsLocation = $this->weightsLocation($transactionId);
        $photosLocation = $this->photosLocation($transactionId);
        $confirmation = DB::table('tb_transaction_customer_confirmation')
            ->where('transaction_id', $transactionId)
            ->first();

        $pinReadyLocation = null;
        $weightsComplete = $totalKg > 0;
        $photosComplete = ($status['photos_complete'] ?? false) === true;
        $pinConfigured = ($status['pin_active'] ?? false) === true;
        if ($weightsComplete && $photosComplete && $pinConfigured && $confirmation !== null) {
            $pinReadyLocation = GeoMaps::locationPayload(
                $confirmation->pin_ready_latitude ?? null,
                $confirmation->pin_ready_longitude ?? null,
            );
            if ($pinReadyLocation === null) {
                $pinReadyLocation = $photosLocation;
            }
        }

        $confirmedLocation = null;
        if (($status['confirmed'] ?? false) === true && $confirmation !== null) {
            $confirmedLocation = GeoMaps::locationPayload(
                $confirmation->confirmed_latitude ?? null,
                $confirmation->confirmed_longitude ?? null,
            );
        }

        return array_filter([
            'weights_location' => $weightsLocation,
            'photos_location' => $photosLocation,
            'pin_ready_location' => $pinReadyLocation,
            'confirmed_location' => $confirmedLocation,
        ], fn ($value) => $value !== null);
    }

    private function weightsLocation(int $transactionId): ?array
    {
        if (SchemaCache::hasColumn('tb_transaction_dtl', 'latitude')) {
            $row = DB::table('tb_transaction_dtl')
                ->where('transaction_id', $transactionId)
                ->where('inactive', 0)
                ->where('tank_waste_weight', '>', 0)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->where('latitude', '!=', '')
                ->where('longitude', '!=', '')
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->first(['latitude', 'longitude']);

            $location = $row !== null
                ? GeoMaps::locationPayload($row->latitude ?? null, $row->longitude ?? null)
                : null;
            if ($location !== null) {
                return $location;
            }
        }

        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return null;
        }

        $scan = DB::table('tb_tank_no_scan')
            ->where('tn_id', $transactionId)
            ->where('inactive', 0)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('latitude', '!=', '')
            ->where('longitude', '!=', '')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first(['latitude', 'longitude']);

        return $scan !== null
            ? GeoMaps::locationPayload($scan->latitude ?? null, $scan->longitude ?? null)
            : null;
    }

    private function photosLocation(int $transactionId): ?array
    {
        $required = TransactionCollectionPhotoService::MIN_PHOTOS_REQUIRED;
        $activeCount = TransactionCollectionPhoto::query()
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->count();

        if ($activeCount < $required) {
            return null;
        }

        $photoWithCoords = TransactionCollectionPhoto::query()
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('latitude', '!=', '')
            ->where('longitude', '!=', '')
            ->orderByDesc('id')
            ->first(['latitude', 'longitude']);

        if ($photoWithCoords instanceof TransactionCollectionPhoto) {
            return GeoMaps::locationPayload($photoWithCoords->latitude, $photoWithCoords->longitude);
        }

        $latestPhoto = TransactionCollectionPhoto::query()
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->orderByDesc('id')
            ->first(['latitude', 'longitude']);

        if (! $latestPhoto instanceof TransactionCollectionPhoto) {
            return null;
        }

        return GeoMaps::locationPayload($latestPhoto->latitude, $latestPhoto->longitude);
    }

    /**
     * @param  list<?string>  $timestamps
     */
    private function latestIsoTimestamp(array $timestamps): ?string
    {
        $latest = null;
        foreach ($timestamps as $timestamp) {
            if ($timestamp === null || $timestamp === '') {
                continue;
            }

            $parsed = Carbon::parse($timestamp);
            if ($latest === null || $parsed->greaterThan($latest)) {
                $latest = $parsed;
            }
        }

        return $latest?->toIso8601String();
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     * @param  array<string, mixed>  $status
     * @return list<array<string, mixed>>
     */
    private function enrichConfirmedStep(Transaction $transaction, array $steps, array $status): array
    {
        $via = trim((string) ($status['confirmed_via'] ?? ''));
        $confirmer = $this->portalQuery->confirmationConfirmer($transaction);

        foreach ($steps as $index => $step) {
            if (($step['key'] ?? '') !== 'confirmed') {
                continue;
            }

            if ($confirmer !== null && ! empty($confirmer['line_label'])) {
                $steps[$index]['confirmer_label'] = (string) $confirmer['line_label'];
            } elseif ($via === 'mobile') {
                $steps[$index]['confirmer_label'] = 'ยืนยันผ่านแอป (ลูกค้าหน้างาน)';
            } elseif ($via === 'portal') {
                $steps[$index]['confirmer_label'] = 'ยืนยันผ่านพอร์ทัลลูกค้า';
            }

            break;
        }

        return $steps;
    }
}
