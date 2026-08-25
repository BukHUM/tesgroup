<?php

namespace App\Support;

/**
 * บรรทัดหมายเหตุ "[รวมรายการ]" บนรายการปลายทาง — ดู docs/PLAN_BACKLOG_RESOLUTION.md
 *
 * ทุกรายการที่รวมเข้าปลายทางเดียวกันใน batch เดียวใช้บรรทัดเดียว
 * และย่อรหัสรายการให้พอดีเนื้อที่ที่เหลือ (`tb_transaction.note` เป็น varchar(255))
 */
final class BacklogMergeNote
{
    /** จำนวนรหัสรายการที่แสดงก่อนย่อเป็น "และอีก N รายการ" */
    private const MAX_REF_LABELS = 6;

    private const REASON_NOTE_LIMIT = 80;

    public static function refLabel(string $ref, ?string $docDate): string
    {
        return $ref.' ('.($docDate ?? '-').')';
    }

    /**
     * @param  list<string>  $refLabels  ผลจาก refLabel() เรียงตามลำดับที่รวม
     */
    public static function line(
        array $refLabels,
        string $resolverName,
        string $reasonLabel,
        ?string $reasonNote,
        string $resolvedAt,
        int $maxLength = TransactionNote::MAX_LENGTH,
    ): string {
        if ($refLabels === []) {
            return '';
        }

        $suffix = " โดย {$resolverName} เมื่อ {$resolvedAt} ({$reasonLabel})";
        if ($reasonNote !== null && trim($reasonNote) !== '') {
            $suffix .= ' — '.mb_substr(trim($reasonNote), 0, self::REASON_NOTE_LIMIT);
        }

        $total = count($refLabels);
        $line = '';

        for ($shown = min($total, self::MAX_REF_LABELS); $shown >= 1; $shown--) {
            $list = implode(', ', array_slice($refLabels, 0, $shown));
            $more = $total - $shown;
            if ($more > 0) {
                $list .= " และอีก {$more} รายการ";
            }

            $line = '[รวมรายการ] จาก '.$list.$suffix;
            if (mb_strlen($line) <= $maxLength) {
                break;
            }
        }

        return $line;
    }
}
