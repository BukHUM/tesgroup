<?php

namespace App\Services\Mobile;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Renders mobile DocA5-style PNG previews (base64) on Laravel — no eqmPDF.
 * Layout is informational; official government forms can be layered later (Blade/PDF).
 */
class MobileDocA5PngService
{
    /** @var array<string, string> */
    private const DOC_LABELS = [
        'doc011' => 'ตช. 01/1 — ข้อมูลสรุป (Laravel)',
        'doc012' => 'ตช. 01/2 — ข้อมูลสรุป (Laravel)',
        'doc02' => 'ตช. 02 — ข้อมูลสรุป (Laravel)',
        'doc03' => 'ตช. 03 — ข้อมูลสรุป (Laravel)',
        'doc04' => 'ตช. 04 — ข้อมูลสรุป (Laravel)',
        'doc05' => 'ตช. 05 — ข้อมูลสรุป (Laravel)',
        'receipt' => 'ใบเสร็จ — ข้อมูลสรุป (Laravel)',
    ];

    private const WIDTH = 1240;

    private const HEIGHT = 1754;

    public function resolveTransaction(string $no): ?Transaction
    {
        $with = [
            'hospital',
            'factory',
            'wasteType',
            'car',
            'driver',
            'details' => static function ($q): void {
                $q->where('inactive', 0)->orderBy('seq');
            },
            'signatures' => static function ($q): void {
                $q->where('inactive', 0)->orderBy('seq');
            },
        ];

        if (ctype_digit($no)) {
            return Transaction::with($with)
                ->where('inactive', 0)
                ->where('id', (int) $no)
                ->first();
        }

        return Transaction::with($with)
            ->where('inactive', 0)
            ->where('ref_no', $no)
            ->first();
    }

    /**
     * @return list<array{URL: string, DOC: string}>
     */
    public function renderManifest(Transaction $transaction, string $docCsv): array
    {
        if (! extension_loaded('gd')) {
            throw new \RuntimeException('PHP extension gd ไม่พร้อมใช้งาน');
        }

        $font = resource_path('fonts/THSarabunNew.ttf');
        if (! is_file($font)) {
            throw new \RuntimeException('ไม่พบฟอนต์ resources/fonts/THSarabunNew.ttf');
        }

        $codes = array_values(array_filter(array_map('trim', explode(',', $docCsv))));
        $out = [];
        foreach ($codes as $code) {
            if (! preg_match('/^[a-zA-Z0-9_]+$/', $code)) {
                continue;
            }
            $binary = $this->renderPngBinary($transaction, $code, $font);
            $out[] = [
                'DOC' => $code,
                'URL' => base64_encode($binary),
            ];
        }

        return $out;
    }

    private function renderPngBinary(Transaction $t, string $docCode, string $fontPath): string
    {
        $im = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        if ($im === false) {
            throw new \RuntimeException('สร้างภาพไม่สำเร็จ');
        }

        $white = imagecolorallocate($im, 255, 255, 255);
        $ink = imagecolorallocate($im, 28, 28, 32);
        $muted = imagecolorallocate($im, 90, 90, 96);
        $accent = imagecolorallocate($im, 0, 92, 128);
        imagefilledrectangle($im, 0, 0, self::WIDTH, self::HEIGHT, $white);

        $lines = $this->buildLines($t, $docCode);
        $title = self::DOC_LABELS[$docCode] ?? ('เอกสาร '.$docCode.' — ข้อมูลสรุป (Laravel)');

        $y = 72;
        imagettftext($im, 28, 0, 56, $y, $accent, $fontPath, $this->clipLine($title, 42));
        $y += 48;
        imageline($im, 48, $y, self::WIDTH - 48, $y, $muted);
        $y += 36;

        $bodySize = 22;
        $lineStep = 34;
        $textBottom = $docCode === 'receipt' ? self::HEIGHT - 480 : self::HEIGHT - 430;
        foreach ($lines as $line) {
            if ($y > $textBottom) {
                break;
            }
            imagettftext($im, $bodySize, 0, 56, $y, $ink, $fontPath, $this->clipLine($line, 52));
            $y += $lineStep;
        }

        $this->drawSignatures($im, $t, $fontPath, $ink, $muted);

        $footer = 'สร้างจากระบบ TES Group (Laravel) — ไม่ใช่แบบฟอร์มทางการจากบริการเดิม';
        imagettftext($im, 18, 0, 56, self::HEIGHT - 48, $muted, $fontPath, $this->clipLine($footer, 58));

        ob_start();
        try {
            if (! imagepng($im, null, 6)) {
                throw new \RuntimeException('บันทึก PNG ไม่สำเร็จ');
            }
            $binary = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($im);
        }

        if ($binary === false || $binary === '') {
            throw new \RuntimeException('PNG ว่างเปล่า');
        }

        return $binary;
    }

    /**
     * @return list<string>
     */
    private function buildLines(Transaction $t, string $docCode): array
    {
        $h = $t->hospital;
        $f = $t->factory;
        $w = $t->wasteType;
        $car = $t->car;
        $driver = $t->driver;

        $docDate = $t->doc_date
            ? Carbon::parse($t->doc_date)->format('d/m/Y')
            : '—';

        $sumTankWaste = $t->relationLoaded('details')
            ? $t->details->sum('tank_waste_weight')
            : $t->details()
                ->where('inactive', 0)
                ->sum('tank_waste_weight');
        $sumLine = 'น้ำหนักรวมในถัง (tank_waste_weight): '
            .($sumTankWaste !== null && $sumTankWaste !== '' ? (string) $sumTankWaste : '—');

        $signCount = $t->relationLoaded('signatures')
            ? $t->signatures->count()
            : $t->signatures()->where('inactive', 0)->count();

        $lines = [
            'รหัสธุรกรรม (id): '.$t->id,
            'เลขที่อ้างอิง: '.$this->nz($t->ref_no),
            'วันที่เอกสาร: '.$docDate,
            'รหัสเอกสารมือถือ: '.$docCode,
            '',
            'โรงพยาบาล: '.$this->nz($h?->hospital_name),
            'โรงงาน: '.$this->nz($f?->full_name ?? $f?->shot_name),
            'ประเภทขยะ: '.$this->nz($w?->waste_name),
            'ทะเบียนรถ: '.$this->nz($car?->car_no),
            'พขร.: '.$this->nz($driver?->full_name ?? $driver?->uname),
            'จำนวนถัง (qty): '.$this->nz((string) $t->qty),
            $sumLine,
            'โหมดถังบนรถ (tankcar): '.$this->nz((string) $t->tankcar),
            'เวลาเข้า: '.$this->nz((string) $t->time_in),
            'เวลาออก: '.$this->nz((string) $t->time_out),
            'จำนวนแถวลายเซ็นในระบบ: '.(string) $signCount,
            'หมายเหตุ: '.$this->nz($t->note),
        ];

        $lines = array_merge($lines, $this->detailLinesForDoc($t, $docCode));

        return $lines;
    }

    /**
     * @param  \GdImage|resource  $im
     */
    private function drawSignatures($im, Transaction $t, string $fontPath, int $ink, int $muted): void
    {
        if (! $t->relationLoaded('signatures')) {
            $t->load(['signatures' => static function ($q): void {
                $q->where('inactive', 0)->orderBy('seq');
            }]);
        }

        $list = $t->signatures->filter(static fn ($s) => (int) $s->inactive === 0)->sortBy('seq')->values();
        if ($list->isEmpty()) {
            $y = self::HEIGHT - 360;
            imagettftext($im, 20, 0, 56, $y, $muted, $fontPath, 'ลายเซ็น: ยังไม่มีข้อมูลใน tb_transaction_sign');

            return;
        }

        $yHeader = self::HEIGHT - 400;
        imagettftext($im, 20, 0, 56, $yHeader, $ink, $fontPath, 'ลายเซ็น (จากระบบ):');

        $maxW = 340;
        $maxH = 100;
        $colW = 380;
        $rowGap = 140;

        foreach ($list->take(6) as $i => $sig) {
            $col = $i % 3;
            $row = intdiv($i, 3);
            $xSlot = 56 + $col * $colW;
            $yImgTop = self::HEIGHT - 370 + $row * $rowGap;

            $src = $this->decodeSignatureImage($sig->sign_image ?? '');
            if ($src !== null) {
                $sw = imagesx($src);
                $sh = imagesy($src);
                if ($sw > 0 && $sh > 0) {
                    $scale = min($maxW / $sw, $maxH / $sh, 1.0);
                    $dw = max(1, (int) round($sw * $scale));
                    $dh = max(1, (int) round($sh * $scale));
                    $dx = $xSlot + (int) (($maxW - $dw) / 2);
                    $dy = $yImgTop + (int) (($maxH - $dh) / 2);
                    imagecopyresampled($im, $src, $dx, $dy, 0, 0, $dw, $dh, $sw, $sh);
                }
                imagedestroy($src);
            }

            $typeTag = (isset($sig->sign_type) && is_string($sig->sign_type) && $sig->sign_type !== '')
                ? '['.$sig->sign_type.'] '
                : '';
            $label = $typeTag.'ลำดับ '.(string) ($sig->seq ?? ($i + 1)).': '.$this->clipLine($this->nz((string) ($sig->sign_name ?? '')), 32);
            imagettftext($im, 16, 0, $xSlot, $yImgTop + $maxH + 22, $muted, $fontPath, $label);
        }
    }

    /**
     * @return (\GdImage|resource)|null
     */
    private function decodeSignatureImage(?string $raw)
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        if (app(MobileSignModeService::class)->isAutoSignImage($raw)) {
            return null;
        }

        $raw = trim($raw);
        if (Str::startsWith($raw, 'data:')) {
            if (preg_match('/^data:image\/\w+;base64,(.+)$/s', $raw, $m)) {
                $raw = $m[1];
            }
        }

        $bin = base64_decode($raw, true);
        if ($bin === false || $bin === '') {
            return null;
        }

        $img = @imagecreatefromstring($bin);

        return $img !== false ? $img : null;
    }

    /**
     * @return list<string>
     */
    private function detailLinesForDoc(Transaction $t, string $docCode): array
    {
        $lines = [];
        $wantDetails = $docCode === 'receipt'
            || str_starts_with($docCode, 'doc');

        if (! $wantDetails) {
            return $lines;
        }

        $details = $t->relationLoaded('details')
            ? $t->details
            : $t->details()->where('inactive', 0)->orderBy('seq')->orderBy('id')->get();

        if ($details->isEmpty()) {
            $lines[] = '';
            $lines[] = '— ไม่มีรายละเอียดถัง (tb_transaction_dtl) —';

            return $lines;
        }

        $lines[] = '';
        $lines[] = $docCode === 'receipt' ? '— รายการถัง (ใบเสร็จ) —' : '— รายละเอียดถัง (สรุป) —';

        $limit = $docCode === 'receipt' ? 28 : 14;
        $n = 0;
        foreach ($details as $d) {
            if ($n >= $limit) {
                $lines[] = '… และอีก '.(string) max(0, $details->count() - $limit).' แถว';
                break;
            }
            $qr = $this->clipLine($this->nz(isset($d->qrcode) ? (string) $d->qrcode : null), 36);
            $tw = $this->nz((string) ($d->tank_waste_weight ?? ''));
            $seq = (string) ($d->seq ?? '-');
            $lines[] = "  #{$seq}  {$qr}  →  {$tw}  kg";
            $n++;
        }

        return $lines;
    }

    private function nz(?string $v): string
    {
        $v = $v === null ? '' : trim($v);

        return $v === '' ? '—' : $v;
    }

    private function clipLine(string $line, int $maxChars): string
    {
        if (function_exists('mb_strlen') && mb_strlen($line) > $maxChars) {
            return mb_substr($line, 0, max(1, $maxChars - 1)).'…';
        }
        if (strlen($line) > $maxChars * 3) {
            return substr($line, 0, $maxChars * 3).'…';
        }

        return $line;
    }
}
