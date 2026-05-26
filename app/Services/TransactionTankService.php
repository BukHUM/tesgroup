<?php

namespace App\Services;

use App\Models\TankQrcode;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3/7 — ถังจาก tb_transaction_dtl (+ join tb_tank_qrcde); ไม่ใช้ tank_ids บนหัวรายการ.
 */
class TransactionTankService
{
    public function __construct(
        private readonly TransactionTankBackfillService $backfill,
    ) {}

    public function displayCsv(Transaction $transaction): string
    {
        $codes = $this->activeTankCodes($transaction);

        return $this->fitColumn($codes->all());
    }

    public function hasTankInfo(Transaction $transaction): bool
    {
        return $this->activeTankCodes($transaction)->isNotEmpty();
    }

    /**
     * หลังบันทึกหัวรายการ — backfill dtl จาก CSV ในฟอร์มเมื่อยังไม่มีแถวรายละเอียด.
     */
    public function afterSave(Transaction $transaction, ?string $requestCsv, int $wasteTypeId): void
    {
        $hasDtl = $transaction->details()
            ->where('inactive', 0)
            ->whereNull('delete_at')
            ->exists();

        if ($hasDtl) {
            return;
        }

        $csv = $requestCsv !== null ? trim($requestCsv) : '';
        if ($csv !== '') {
            $this->backfill->backfillRow($transaction->id, $csv, $wasteTypeId, false);
        }
    }

    /**
     * @return Collection<int, string>
     */
    private function activeTankCodes(Transaction $transaction): Collection
    {
        $details = $transaction->relationLoaded('details')
            ? $transaction->details
            : $transaction->details()->with('tank:id,qrcode,tank_code')->get();

        return $details
            ->where('inactive', 0)
            ->whereNull('delete_at')
            ->sortBy('seq')
            ->map(function ($detail) {
                if ($detail->relationLoaded('tank') && $detail->tank) {
                    $code = trim((string) ($detail->tank->qrcode ?: $detail->tank->tank_code));

                    return $code !== '' ? $code : null;
                }

                if (Schema::hasColumn($detail->getTable(), 'qrcode')) {
                    $legacy = trim((string) ($detail->qrcode ?? ''));

                    return $legacy !== '' && ! in_array($legacy, ['null', 'NULL', '.00'], true)
                        ? $legacy
                        : null;
                }

                if ((int) ($detail->qr_id ?? 0) > 0) {
                    $tank = TankQrcode::query()->find($detail->qr_id);
                    if ($tank) {
                        $code = trim((string) ($tank->qrcode ?: $tank->tank_code));

                        return $code !== '' ? $code : null;
                    }
                }

                return null;
            })
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * @param  list<string>  $tokens
     */
    private function fitColumn(array $tokens): string
    {
        if ($tokens === []) {
            return '';
        }

        $csv = implode(',', $tokens);
        if (strlen($csv) <= 50) {
            return $csv;
        }

        $fitted = '';
        foreach ($tokens as $token) {
            $next = $fitted === '' ? $token : $fitted.','.$token;
            if (strlen($next) > 50) {
                break;
            }
            $fitted = $next;
        }

        return $fitted !== '' ? $fitted : substr($csv, 0, 50);
    }
}
