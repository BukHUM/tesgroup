<?php

namespace App\Services\Mobile;

use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Models\TransactionSign;
use App\Models\User;
use App\Services\TransactionPersonnelService;
use App\Support\SchemaCache;
use App\Support\TransactionCollectionMode;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Builds thermal receipt JSON for mobile ESC/POS printing (58mm).
 * Field names match legacy eqmPDF DocA5 receipt payload.
 *
 * Variants:
 * - full — per-tank / per-bag line items (default, backward compatible)
 * - summary — totals only (ฉบับย่อ)
 */
class MobileReceiptThermalService
{
    public const VARIANT_FULL = 'full';

    public const VARIANT_SUMMARY = 'summary';

    public function __construct(
        private readonly MobileDocA5PngService $docA5,
        private readonly TransactionPersonnelService $personnel,
    ) {}

    public static function normalizeVariant(?string $variant): string
    {
        $v = strtolower(trim((string) $variant));

        return $v === self::VARIANT_SUMMARY ? self::VARIANT_SUMMARY : self::VARIANT_FULL;
    }

    public function resolveTransaction(string $no): ?Transaction
    {
        $transaction = $this->docA5->resolveTransaction($no);
        if ($transaction === null) {
            return null;
        }

        $this->ensureRelations($transaction);

        return $transaction;
    }

    /**
     * @return array<string, mixed>
     */
    public function buildPayload(Transaction $transaction, ?string $variant = null): array
    {
        $this->ensureRelations($transaction);

        $variant = self::normalizeVariant($variant);
        $driver = $this->personnel->resolveDriverUser($transaction);
        $workers = $this->personnel->resolveWorkerUsers($transaction);

        $workerFields = $this->workerNameFields($workers);
        $tesSign = $this->signatureByType($transaction, 'tes');
        $hosSign = $this->signatureByType($transaction, 'hos');

        $details = $this->detailWeightRows($transaction);
        $isBag = TransactionCollectionMode::isBagOnly($transaction->tankcar);

        return array_merge([
            'HOS_NAME' => $this->nz($transaction->hospital?->hospital_name),
            'DOC_DATE' => $transaction->doc_date
                ? Carbon::parse($transaction->doc_date)->format('d/m/Y')
                : '',
            // ใช้เลขที่เดียวกับรายการเก็บขน (เช่น TN-2608260021)
            // แทนการนำ primary key ไปเติมศูนย์เป็นเลขเอกสารอีกชุด
            'DOC_NO' => $transaction->display_ref_no,
            'CAR_NO' => $this->nz($transaction->car?->car_no),
            'DRIVER_NAME' => $this->userDisplayName($driver),
            'WASTE_TYPE_NAME' => $this->wasteTypeName($transaction),
            'IS_BAG_MODE' => $isBag ? 'Y' : 'N',
            'BAG_COUNT' => $isBag ? (string) ((int) ($transaction->qty ?? 0)) : '',
            'DETAIL_WEIGHT' => json_encode($details, JSON_UNESCAPED_UNICODE),
            'RECEIPT_VARIANT' => $variant,
            'BASE64TES' => $tesSign['base64'],
            'BASE64HOS' => $hosSign['base64'],
            'TES_EMP_NAME' => $tesSign['name'],
            'HOS_EMP_NAME' => $hosSign['name'],
            'FAC_NAME' => $this->nz(
                $transaction->factory?->full_name ?? $transaction->factory?->shot_name
            ),
            'QR_LINK' => route('portal.transactions.receipt', (int) $transaction->id),
        ], $workerFields);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildWithPreview(Transaction $transaction, ?string $variant = null): array
    {
        $variant = self::normalizeVariant($variant);
        $payload = $this->buildPayload($transaction, $variant);
        $payload['preview_png_base64'] = $this->previewPngBase64($transaction, $variant);

        return $payload;
    }

    private function previewPngBase64(Transaction $transaction, string $variant): string
    {
        try {
            // Resolve lazily to avoid constructor cycle with ThermalReceiptPngService.
            $binary = app(ThermalReceiptPngService::class)->renderPngBinary($transaction, $variant);
            if ($binary === null || $binary === '') {
                return '';
            }

            return base64_encode($binary);
        } catch (\Throwable) {
            return '';
        }
    }

    private function ensureRelations(Transaction $transaction): void
    {
        $transaction->loadMissing([
            'hospital',
            'factory',
            'car',
            'driver',
            'wasteType',
            'transactionWorkers' => static function ($q): void {
                $q->where('inactive', 0)->orderBy('seq');
            },
            'transactionWorkers.user',
            'details' => static function ($q): void {
                $q->where('inactive', 0)->orderBy('seq')->orderBy('id');
            },
            'details.tank',
            'details.wasteType',
            'signatures' => static function ($q): void {
                $q->where('inactive', 0)->orderBy('seq');
            },
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function workerNameFields(Collection $workers): array
    {
        $fields = [];
        foreach (range(2, 6) as $slot) {
            $fields['WORKER'.$slot.'_NAME'] = '';
        }

        $index = 0;
        foreach ($workers as $user) {
            if (! $user instanceof User) {
                continue;
            }
            $slot = 2 + $index;
            if ($slot > 6) {
                break;
            }
            $fields['WORKER'.$slot.'_NAME'] = $this->userDisplayName($user);
            $index++;
        }

        return $fields;
    }

    private function wasteTypeName(Transaction $transaction): string
    {
        $names = [];
        $header = $this->nz($transaction->wasteType?->waste_name);
        if ($header !== '') {
            $names[] = $header;
        }

        foreach ($transaction->details as $detail) {
            $name = $this->nz($detail->wasteType?->waste_name);
            if ($name !== '' && ! in_array($name, $names, true)) {
                $names[] = $name;
            }
        }

        return implode(', ', $names);
    }

    /**
     * @return list<array{SEQ: int, QRCODE: string, BAG_CODE?: string, BAG_COUNT?: string, TANK_WEIGHT: string, WASTE_WEIGHT: string, TANK_WASTE_WEIGHT: string}>
     */
    private function detailWeightRows(Transaction $transaction): array
    {
        if (TransactionCollectionMode::isBagOnly($transaction->tankcar)) {
            return $this->bagDetailWeightRows($transaction);
        }

        $rows = [];
        foreach ($transaction->details as $detail) {
            $seq = (int) ($detail->seq ?? 0);
            if ($seq <= 0) {
                $seq = count($rows) + 1;
            }

            $rows[] = [
                'SEQ' => $seq,
                'QRCODE' => $this->nz($detail->displayQrcode()),
                'TANK_WEIGHT' => $this->formatWeight($detail->tank_weight),
                'WASTE_WEIGHT' => $this->formatWeight($detail->waste_weight),
                'TANK_WASTE_WEIGHT' => $this->formatWeight($detail->tank_waste_weight),
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{SEQ: int, QRCODE: string, BAG_CODE: string, BAG_COUNT: string, TANK_WEIGHT: string, WASTE_WEIGHT: string, TANK_WASTE_WEIGHT: string}>
     */
    private function bagDetailWeightRows(Transaction $transaction): array
    {
        $rows = [];
        foreach ($transaction->details as $detail) {
            $seq = (int) ($detail->seq ?? 0);
            if ($seq <= 0) {
                $seq = count($rows) + 1;
            }
            $bagCount = TransactionCollectionMode::bagCountFromLabel(
                $this->legacyDetailQrcodeLabel($detail),
            );
            if ($bagCount <= 0) {
                $bagCount = 1;
            }

            $rows[] = [
                'SEQ' => $seq,
                'QRCODE' => TransactionCollectionMode::BAG_DISPLAY_LABEL,
                'BAG_CODE' => TransactionCollectionMode::BAG_CODE_DISPLAY,
                'BAG_COUNT' => (string) $bagCount,
                'TANK_WEIGHT' => '0.00',
                'WASTE_WEIGHT' => $this->formatWeight($detail->waste_weight),
                'TANK_WASTE_WEIGHT' => $this->formatWeight($detail->tank_waste_weight),
            ];
        }

        return $rows;
    }

    /**
     * @return array{base64: string, name: string}
     */
    private function signatureByType(Transaction $transaction, string $type): array
    {
        $sign = $transaction->signatures
            ->first(static fn (TransactionSign $s) => strtolower((string) ($s->sign_type ?? '')) === $type);

        if ($sign === null) {
            return ['base64' => '', 'name' => ''];
        }

        return [
            'base64' => $this->rawSignatureBase64($sign->sign_image),
            'name' => $this->nz($sign->sign_name),
        ];
    }

    private function rawSignatureBase64(?string $raw): string
    {
        if ($raw === null || trim($raw) === '') {
            return '';
        }

        if (app(MobileSignModeService::class)->isAutoSignImage($raw)) {
            return '';
        }

        $raw = trim($raw);
        if (Str::startsWith($raw, 'data:')) {
            if (preg_match('/^data:image\/\w+;base64,(.+)$/s', $raw, $matches)) {
                return preg_replace('/\s+/', '', $matches[1]) ?? $matches[1];
            }

            return '';
        }

        return preg_replace('/\s+/', '', $raw) ?? $raw;
    }

    private function userDisplayName(?User $user): string
    {
        if ($user === null) {
            return '';
        }

        $name = trim((string) ($user->full_name ?? ''));
        if ($name !== '') {
            return $name;
        }

        return trim((string) ($user->uname ?? ''));
    }

    /**
     * Legacy tb_transaction_dtl.qrcode (bag round label) — column dropped in phase 7.
     * Never read $detail->qrcode under Model::shouldBeStrict().
     */
    private function legacyDetailQrcodeLabel(TransactionDtl $detail): ?string
    {
        if (! SchemaCache::hasColumn($detail->getTable(), 'qrcode')) {
            return null;
        }

        $attrs = $detail->getAttributes();
        if (! array_key_exists('qrcode', $attrs)) {
            return null;
        }

        $label = trim((string) ($attrs['qrcode'] ?? ''));

        return $label !== '' ? $label : null;
    }

    private function formatWeight(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function nz(?string $value): string
    {
        $value = $value === null ? '' : trim($value);

        return $value;
    }
}
