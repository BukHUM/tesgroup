<?php

namespace App\Services\Mobile;

use App\Models\Transaction;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;

/**
 * Renders the SAME 58mm thermal receipt layout that the mobile app prints,
 * as a tall narrow PNG for on-screen display in the customer portal.
 *
 * The content/order mirrors mobile_app/lib/printpos/thermal_receipt_ticket.dart
 * and consumes the identical payload from {@see MobileReceiptThermalService}.
 */
class ThermalReceiptPngService
{
    private const COMPANY_SHORT_NAME = 'THAI ENVIRONMENT SYSTEM GROUP';

    /** Canvas width (px). 58mm printable is 384px; render at 1.5x for crisp screen. */
    private const W = 576;

    private const PAD_X = 28;

    private const PAD_BOTTOM = 40;

    /** Draw into a generously tall canvas, then crop to real content height. */
    private const MAX_H = 5000;

    private const SIZE_HEADER = 32;

    private const SIZE_BODY = 28;

    private const SIZE_TABLE = 25;

    private const SIZE_SMALL = 24;

    private string $font;

    public function __construct(
        private readonly MobileReceiptThermalService $receipt,
    ) {
        $this->font = resource_path('fonts/THSarabunNew.ttf');
    }

    /** Resolve by ref_no or numeric id, matching the mobile print flow. */
    public function resolveTransaction(string $no): ?Transaction
    {
        return $this->receipt->resolveTransaction($no);
    }

    /** Render the receipt PNG binary; returns null when GD/font is unavailable. */
    public function renderPngBinary(Transaction $transaction, ?string $variant = null): ?string
    {
        if (! extension_loaded('gd') || ! is_file($this->font)) {
            return null;
        }

        $variant = MobileReceiptThermalService::normalizeVariant($variant);
        $data = $this->receipt->buildPayload($transaction, $variant);

        $im = imagecreatetruecolor(self::W, self::MAX_H);
        if ($im === false) {
            return null;
        }

        imagealphablending($im, true);
        $white = imagecolorallocate($im, 255, 255, 255);
        // Pure black + darker muted — soft gray AA edges print faint on thermal.
        $ink = imagecolorallocate($im, 0, 0, 0);
        $muted = imagecolorallocate($im, 48, 48, 48);
        imagefilledrectangle($im, 0, 0, self::W, self::MAX_H, $white);

        $y = 36;

        $y = $this->drawLogo($im, $y);
        $y = $this->boldCenter($im, self::SIZE_BODY, $y, $ink, self::COMPANY_SHORT_NAME) + 14;

        $y = $this->doubleDivider($im, $y, $ink) + 6;
        $y = $this->boldCenter($im, self::SIZE_HEADER, $y, $ink, $this->str($data['HOS_NAME'] ?? '')) + 8;
        $y = $this->doubleDivider($im, $y, $ink) + 14;

        $y = $this->left($im, self::SIZE_BODY, $y, $ink, 'วันที่บันทึก: '.$this->str($data['DOC_DATE'] ?? ''));
        $y = $this->left($im, self::SIZE_BODY, $y, $ink, 'เลขที่บันทึก: '.$this->str($data['DOC_NO'] ?? ''));
        $y = $this->left($im, self::SIZE_BODY, $y, $ink, 'ทะเบียนรถ:   '.$this->str($data['CAR_NO'] ?? ''));

        $y = $this->singleDivider($im, $y + 4, $muted) + 10;
        $y = $this->left($im, self::SIZE_BODY, $y, $ink, 'พนักงานขับรถ:');
        $y = $this->left($im, self::SIZE_BODY, $y, $ink, $this->str($data['DRIVER_NAME'] ?? ''));
        $y = $this->singleDivider($im, $y + 4, $muted) + 10;
        $y = $this->left($im, self::SIZE_BODY, $y, $ink, 'พนักงานเก็บขน:');

        $workerIndex = 0;
        foreach ([2, 3, 4, 5, 6] as $slot) {
            $name = $this->str($data['WORKER'.$slot.'_NAME'] ?? '');
            if ($name === '') {
                continue;
            }
            $workerIndex++;
            $y = $this->left($im, self::SIZE_BODY, $y, $ink, $workerIndex.'.'.$name);
        }

        $y = $this->singleDivider($im, $y + 4, $muted) + 10;
        $y = $this->left(
            $im,
            self::SIZE_BODY,
            $y,
            $ink,
            'ประเภทขยะ : '.$this->str($data['WASTE_TYPE_NAME'] ?? ''),
        );
        $y = $this->singleDivider($im, $y + 4, $muted) + 12;
        $sectionTitle = $variant === MobileReceiptThermalService::VARIANT_SUMMARY
            ? 'น้ำหนักเก็บขน'
            : 'รายการเก็บขน';
        $y = $this->boldCenter($im, self::SIZE_BODY, $y, $ink, $sectionTitle) + 4;
        $variantLabel = $variant === MobileReceiptThermalService::VARIANT_SUMMARY
            ? 'ฉบับย่อ'
            : 'ฉบับเต็ม';
        $y = $this->center($im, self::SIZE_SMALL, $y, $muted, $variantLabel) + 8;

        $isBag = strtoupper($this->str($data['IS_BAG_MODE'] ?? '')) === 'Y';
        $rows = $this->detailRows($data['DETAIL_WEIGHT'] ?? null);

        if ($variant === MobileReceiptThermalService::VARIANT_SUMMARY) {
            $y = $isBag
                ? $this->drawBagSummary($im, $y, $ink, $muted, $rows)
                : $this->drawTankSummary($im, $y, $ink, $muted, $rows);
        } else {
            $y = $isBag
                ? $this->drawBagTable($im, $y, $ink, $muted, $rows)
                : $this->drawTankTable($im, $y, $ink, $muted, $rows);
        }

        $y = $this->doubleDivider($im, $y + 6, $ink) + 16;

        $y = $this->boldCenter($im, self::SIZE_BODY, $y, $ink, 'พนักงานขับรถ') + 6;
        $y = $this->drawSignature($im, $y, $this->str($data['BASE64TES'] ?? ''));
        $y = $this->center($im, self::SIZE_BODY, $y, $ink, $this->str($data['TES_EMP_NAME'] ?? ''));
        $y = $this->singleDivider($im, $y + 6, $muted) + 16;

        $y = $this->boldCenter($im, self::SIZE_BODY, $y, $ink, 'เจ้าหน้าที่โรงพยาบาล') + 6;
        $y = $this->drawSignature($im, $y, $this->str($data['BASE64HOS'] ?? ''));
        $y = $this->center($im, self::SIZE_BODY, $y, $ink, $this->str($data['HOS_EMP_NAME'] ?? ''));
        $y = $this->singleDivider($im, $y + 6, $muted) + 16;

        $y = $this->boldCenter($im, self::SIZE_BODY, $y, $ink, 'ศูนย์กำจัดมูลฝอย') + 4;
        $y = $this->center($im, self::SIZE_BODY, $y, $ink, $this->str($data['FAC_NAME'] ?? '')) + 12;

        $y = $this->drawQr($im, $y, $this->str($data['QR_LINK'] ?? ''));

        return $this->crop($im, $y + self::PAD_BOTTOM);
    }

    // --- sections ---------------------------------------------------------

    private function drawLogo(\GdImage $im, int $y): int
    {
        $path = base_path('mobile_app/images/HEAD_TES03.jpg');
        if (! is_file($path)) {
            $path = public_path('logo.png');
        }
        if (! is_file($path)) {
            return $y;
        }

        $logo = @imagecreatefromstring((string) @file_get_contents($path));
        if ($logo === false) {
            return $y;
        }

        $sw = imagesx($logo);
        $sh = imagesy($logo);
        $targetW = (int) round(self::W * 0.55);
        $scale = $sw > 0 ? min($targetW / $sw, 1.6) : 1.0;
        $dw = max(1, (int) round($sw * $scale));
        $dh = max(1, (int) round($sh * $scale));
        $dx = (int) round((self::W - $dw) / 2);

        imagecopyresampled($im, $logo, $dx, $y, 0, 0, $dw, $dh, $sw, $sh);
        imagedestroy($logo);

        return $y + $dh + 14;
    }

    /**
     * @param  list<array<string,mixed>>  $rows
     */
    private function drawBagTable(\GdImage $im, int $y, int $ink, int $muted, array $rows): int
    {
        $rightEdge = self::W - self::PAD_X;
        $codeX = self::PAD_X + 104;
        $bagWeightRight = self::PAD_X + 290;
        $wasteRight = self::PAD_X + 405;
        $this->strokeText($im, self::SIZE_TABLE, self::PAD_X, $y + self::SIZE_TABLE, $ink, 'ชั่งครั้งที่');
        $this->strokeText($im, self::SIZE_TABLE, $codeX, $y + self::SIZE_TABLE, $ink, 'รหัสถุง');
        $this->right($im, self::SIZE_TABLE, $bagWeightRight, $y + self::SIZE_TABLE, $ink, 'น้ำหนักถุง');
        $this->right($im, self::SIZE_TABLE, $wasteRight, $y + self::SIZE_TABLE, $ink, 'มูลฝอย');
        $this->right($im, self::SIZE_TABLE, $rightEdge, $y + self::SIZE_TABLE, $ink, 'รวม');
        $y += self::SIZE_TABLE + 12;
        $y = $this->singleDivider($im, $y, $muted) + 8;

        $total = 0.0;
        foreach ($rows as $index => $row) {
            $seq = $this->str($row['SEQ'] ?? '');
            if ($seq === '') {
                $seq = (string) ($index + 1);
            }
            $bagCode = $this->str($row['BAG_CODE'] ?? '');
            if ($bagCode === '') {
                $bagCode = '000';
            }
            $waste = (float) ($row['WASTE_WEIGHT'] ?? 0);
            $combined = (float) ($row['TANK_WASTE_WEIGHT'] ?? 0);
            $total += $combined;
            $this->strokeText($im, self::SIZE_TABLE, self::PAD_X, $y + self::SIZE_TABLE, $ink, $seq);
            $this->strokeText($im, self::SIZE_TABLE, $codeX, $y + self::SIZE_TABLE, $ink, $bagCode);
            // ไม่มีการชั่งน้ำหนักถุงแยก — แสดง 00 ตามแบบฟอร์ม
            $this->right($im, self::SIZE_TABLE, $bagWeightRight, $y + self::SIZE_TABLE, $ink, '00');
            $this->right($im, self::SIZE_TABLE, $wasteRight, $y + self::SIZE_TABLE, $ink, $this->fnnum($waste));
            $this->right($im, self::SIZE_TABLE, $rightEdge, $y + self::SIZE_TABLE, $ink, $this->fnnum($combined));
            $y += self::SIZE_TABLE + 12;
        }

        $y = $this->singleDivider($im, $y, $muted) + 8;
        $this->strokeText($im, self::SIZE_BODY, self::PAD_X, $y + self::SIZE_BODY, $ink, 'รวมน้ำหนักถุงติดเชื้อ');
        $this->right($im, self::SIZE_BODY, $rightEdge, $y + self::SIZE_BODY, $ink, $this->fnnum($total));

        return $y + self::SIZE_BODY + 10;
    }

    /**
     * @param  list<array<string,mixed>>  $rows
     */
    private function drawBagSummary(\GdImage $im, int $y, int $ink, int $muted, array $rows): int
    {
        $rightEdge = self::W - self::PAD_X;
        $total = 0.0;
        foreach ($rows as $row) {
            $total += (float) ($row['TANK_WASTE_WEIGHT'] ?? 0);
        }

        $this->strokeText($im, self::SIZE_BODY, self::PAD_X, $y + self::SIZE_BODY, $ink, 'จำนวนครั้งที่ชั่ง');
        $this->right($im, self::SIZE_BODY, $rightEdge, $y + self::SIZE_BODY, $ink, (string) count($rows));
        $y += self::SIZE_BODY + 10;
        $y = $this->singleDivider($im, $y, $muted) + 8;
        $this->strokeText($im, self::SIZE_BODY, self::PAD_X, $y + self::SIZE_BODY, $ink, 'รวมน้ำหนักถุงติดเชื้อ');
        $this->right($im, self::SIZE_BODY, $rightEdge, $y + self::SIZE_BODY, $ink, $this->fnnum($total));

        return $y + self::SIZE_BODY + 10;
    }

    /**
     * @param  list<array<string,mixed>>  $rows
     */
    private function drawTankSummary(\GdImage $im, int $y, int $ink, int $muted, array $rows): int
    {
        $rightEdge = self::W - self::PAD_X;
        $sumTank = 0.0;
        $sumWaste = 0.0;
        $sumCombined = 0.0;
        foreach ($rows as $row) {
            $sumTank += (float) ($row['TANK_WEIGHT'] ?? 0);
            $sumWaste += (float) ($row['WASTE_WEIGHT'] ?? 0);
            $sumCombined += (float) ($row['TANK_WASTE_WEIGHT'] ?? 0);
        }

        $this->strokeText($im, self::SIZE_BODY, self::PAD_X, $y + self::SIZE_BODY, $ink, 'จำนวนถังที่ชั่ง');
        $this->right($im, self::SIZE_BODY, $rightEdge, $y + self::SIZE_BODY, $ink, (string) count($rows));
        $y += self::SIZE_BODY + 10;
        $y = $this->singleDivider($im, $y, $muted) + 8;

        foreach ([
            ['รวมน้ำหนักถัง', $sumTank],
            ['รวมน้ำหนักมูลฝอย', $sumWaste],
            ['รวมน้ำหนักถัง+มูลฝอย', $sumCombined],
        ] as [$label, $value]) {
            $this->strokeText($im, self::SIZE_BODY, self::PAD_X, $y + self::SIZE_BODY, $ink, $label);
            $this->right($im, self::SIZE_BODY, $rightEdge, $y + self::SIZE_BODY, $ink, $this->fnnum($value));
            $y += self::SIZE_BODY + 8;
        }

        return $y + 2;
    }

    /**
     * @param  list<array<string,mixed>>  $rows
     */
    private function drawTankTable(\GdImage $im, int $y, int $ink, int $muted, array $rows): int
    {
        $inner = self::W - self::PAD_X * 2;
        // Column right edges scaled from printer widths (qr168/tank72/waste72/total72).
        $tankR = self::PAD_X + (int) round($inner * (168 + 72) / 384);
        $wasteR = self::PAD_X + (int) round($inner * (168 + 72 + 72) / 384);
        $totalR = self::PAD_X + $inner;

        $this->strokeText($im, self::SIZE_TABLE, self::PAD_X, $y + self::SIZE_TABLE, $ink, '# คิวอาร์โค้ด');
        $this->right($im, self::SIZE_TABLE, $tankR, $y + self::SIZE_TABLE, $ink, 'ถัง');
        $this->right($im, self::SIZE_TABLE, $wasteR, $y + self::SIZE_TABLE, $ink, 'มูลฝอย');
        $this->right($im, self::SIZE_TABLE, $totalR, $y + self::SIZE_TABLE, $ink, 'รวม');
        $y += self::SIZE_TABLE + 12;
        $y = $this->singleDivider($im, $y, $muted) + 8;

        $sumTank = 0.0;
        $sumWaste = 0.0;
        $sumCombined = 0.0;
        foreach ($rows as $row) {
            $seq = $this->str($row['SEQ'] ?? '');
            $qr = $this->str($row['QRCODE'] ?? '');
            $tank = (float) ($row['TANK_WEIGHT'] ?? 0);
            $waste = (float) ($row['WASTE_WEIGHT'] ?? 0);
            $combined = (float) ($row['TANK_WASTE_WEIGHT'] ?? 0);
            $sumTank += $tank;
            $sumWaste += $waste;
            $sumCombined += $combined;

            $label = $this->clip($seq.'. '.$qr, 20);
            $this->strokeText($im, self::SIZE_TABLE, self::PAD_X, $y + self::SIZE_TABLE, $ink, $label);
            $this->right($im, self::SIZE_TABLE, $tankR, $y + self::SIZE_TABLE, $ink, $this->fnnum($tank));
            $this->right($im, self::SIZE_TABLE, $wasteR, $y + self::SIZE_TABLE, $ink, $this->fnnum($waste));
            $this->right($im, self::SIZE_TABLE, $totalR, $y + self::SIZE_TABLE, $ink, $this->fnnum($combined));
            $y += self::SIZE_TABLE + 12;
        }

        $y = $this->singleDivider($im, $y, $muted) + 8;
        $rightEdge = self::W - self::PAD_X;
        foreach ([
            ['รวมน้ำหนักถัง', $sumTank],
            ['รวมน้ำหนักมูลฝอย', $sumWaste],
            ['รวมน้ำหนักถัง+มูลฝอย', $sumCombined],
        ] as [$label, $value]) {
            $this->strokeText($im, self::SIZE_BODY, self::PAD_X, $y + self::SIZE_BODY, $ink, $label);
            $this->right($im, self::SIZE_BODY, $rightEdge, $y + self::SIZE_BODY, $ink, $this->fnnum($value));
            $y += self::SIZE_BODY + 8;
        }

        return $y + 2;
    }

    private function drawSignature(\GdImage $im, int $y, string $base64): int
    {
        if ($base64 === '') {
            return $y;
        }

        $bin = base64_decode($base64, true);
        if ($bin === false || $bin === '') {
            return $y;
        }

        $sig = @imagecreatefromstring($bin);
        if ($sig === false) {
            return $y;
        }

        $sw = imagesx($sig);
        $sh = imagesy($sig);
        $targetH = 90;
        $scale = $sh > 0 ? min($targetH / $sh, (self::W - self::PAD_X * 2) / max(1, $sw)) : 1.0;
        $dw = max(1, (int) round($sw * $scale));
        $dh = max(1, (int) round($sh * $scale));
        $dx = (int) round((self::W - $dw) / 2);

        imagecopyresampled($im, $sig, $dx, $y, 0, 0, $dw, $dh, $sw, $sh);
        imagedestroy($sig);

        return $y + $dh + 6;
    }

    private function drawQr(\GdImage $im, int $y, string $link): int
    {
        $link = trim($link);
        if ($link === '') {
            return $y;
        }

        try {
            $png = (string) (new QRCode([
                'outputInterface' => QRGdImagePNG::class,
                'outputBase64' => false,
                'scale' => 8,
                'eccLevel' => EccLevel::L,
                'quietzoneSize' => 2,
            ]))->render($link);
            if (str_starts_with($png, 'data:')) {
                $comma = strpos($png, ',');
                $png = $comma !== false ? (string) base64_decode(substr($png, $comma + 1), true) : '';
            }
            $qr = $png !== '' ? @imagecreatefromstring($png) : false;
        } catch (\Throwable) {
            return $y;
        }

        if ($qr === false) {
            return $y;
        }

        $sw = imagesx($qr);
        $target = 220;
        $dx = (int) round((self::W - $target) / 2);
        imagecopyresampled($im, $qr, $dx, $y, 0, 0, $target, $target, $sw, $sw);
        imagedestroy($qr);

        return $y + $target;
    }

    // --- primitives -------------------------------------------------------

    /** @return array<int,int> */
    private function text(\GdImage $im, int $size, int $x, int $yBaseline, int $color, string $text): array
    {
        return imagettftext($im, $size, 0, $x, $yBaseline, $color, $this->font, $text) ?: [];
    }

    /** Draw a left line at cursor $y (top) and return the advanced cursor. */
    private function left(\GdImage $im, int $size, int $y, int $color, string $text): int
    {
        $this->strokeText($im, $size, self::PAD_X, $y + $size, $color, $text);

        return $y + $size + 10;
    }

    private function center(\GdImage $im, int $size, int $y, int $color, string $text): int
    {
        $w = $this->textWidth($size, $text);
        $x = (int) round((self::W - $w) / 2);
        $this->strokeText($im, $size, $x, $y + $size, $color, $text);

        return $y + $size + 10;
    }

    private function boldCenter(\GdImage $im, int $size, int $y, int $color, string $text): int
    {
        $w = $this->textWidth($size, $text);
        $x = (int) round((self::W - $w) / 2);
        $this->strokeText($im, $size, $x, $y + $size, $color, $text);

        return $y + $size + 10;
    }

    private function right(\GdImage $im, int $size, int $rightEdge, int $yBaseline, int $color, string $text): void
    {
        $w = $this->textWidth($size, $text);
        $this->strokeText($im, $size, $rightEdge - $w, $yBaseline, $color, $text);
    }

    /** Fake-bold for thermal — TTF once looks thin after 576→384 downscale. */
    private function strokeText(\GdImage $im, int $size, int $x, int $yBaseline, int $color, string $text): void
    {
        $this->text($im, $size, $x, $yBaseline, $color, $text);
        $this->text($im, $size, $x + 1, $yBaseline, $color, $text);
    }

    private function textWidth(int $size, string $text): int
    {
        $box = imagettfbbox($size, 0, $this->font, $text);
        if ($box === false) {
            return 0;
        }

        return abs($box[2] - $box[0]);
    }

    private function doubleDivider(\GdImage $im, int $y, int $color): int
    {
        imagefilledrectangle($im, self::PAD_X, $y, self::W - self::PAD_X, $y + 1, $color);
        imagefilledrectangle($im, self::PAD_X, $y + 5, self::W - self::PAD_X, $y + 6, $color);

        return $y + 8;
    }

    private function singleDivider(\GdImage $im, int $y, int $color): int
    {
        $x = self::PAD_X;
        $end = self::W - self::PAD_X;
        while ($x < $end) {
            imagefilledrectangle($im, $x, $y, min($x + 8, $end), $y + 1, $color);
            $x += 14;
        }

        return $y + 2;
    }

    private function crop(\GdImage $im, int $height): ?string
    {
        $height = max(1, min(self::MAX_H, $height));
        $out = imagecrop($im, ['x' => 0, 'y' => 0, 'width' => self::W, 'height' => $height]);
        imagedestroy($im);
        if ($out === false) {
            return null;
        }

        ob_start();
        try {
            if (! imagepng($out, null, 6)) {
                return null;
            }
            $binary = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($out);
        }

        return ($binary === false || $binary === '') ? null : $binary;
    }

    // --- data helpers -----------------------------------------------------

    /**
     * @return list<array<string,mixed>>
     */
    private function detailRows(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter($raw, 'is_array'));
        }
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_values(array_filter($decoded, 'is_array'));
            }
        }

        return [];
    }

    private function fnnum(mixed $value): string
    {
        return number_format((float) $value, 2, '.', ',');
    }

    private function str(mixed $value): string
    {
        return trim((string) ($value ?? ''));
    }

    private function clip(string $text, int $maxChars): string
    {
        if (mb_strlen($text) <= $maxChars) {
            return $text;
        }

        return mb_substr($text, 0, max(1, $maxChars - 1)).'…';
    }
}
