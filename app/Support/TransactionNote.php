<?php

namespace App\Support;

/**
 * ต่อบรรทัดหมายเหตุของรายการขนส่ง — `tb_transaction.note` เป็น varchar(255)
 * ถ้าต่อเกินความยาวคอลัมน์ MySQL จะ error 1406 ตอน save
 */
final class TransactionNote
{
    public const MAX_LENGTH = 255;

    /** สัญลักษณ์บอกว่ามีบรรทัดเก่าถูกตัดออก — รายละเอียดเต็มดูได้จากประวัติการแก้ไข */
    private const TRUNCATION_MARK = '…';

    /**
     * ต่อ $line ท้าย $existing โดยรักษาความยาวไม่ให้เกิน $limit
     * ถ้าไม่พอ จะตัดบรรทัดเก่าสุดออกก่อน (บรรทัดใหม่สุดสำคัญที่สุด)
     */
    public static function appendLine(?string $existing, string $line, int $limit = self::MAX_LENGTH): string
    {
        $lines = self::splitLines($existing);
        $line = self::normalizeLine($line);

        if ($line !== '') {
            $lines[] = $line;
        }

        if ($lines === []) {
            return '';
        }

        $newest = $lines[count($lines) - 1];

        /** @var list<string> $kept */
        $kept = [];
        $dropped = false;

        foreach (array_reverse($lines) as $candidate) {
            $attempt = array_merge([$candidate], $kept);
            if (mb_strlen(implode("\n", $attempt)) > $limit) {
                $dropped = true;
                break;
            }

            $kept = $attempt;
        }

        if ($kept === []) {
            return rtrim(mb_substr($newest, 0, $limit));
        }

        $result = implode("\n", $kept);
        if ($dropped && mb_strlen($result) + mb_strlen(self::TRUNCATION_MARK) + 1 <= $limit) {
            $result = self::TRUNCATION_MARK."\n".$result;
        }

        return $result;
    }

    /** @return list<string> */
    private static function splitLines(?string $note): array
    {
        $note = trim((string) $note);
        if ($note === '') {
            return [];
        }

        $lines = [];
        foreach (preg_split('/\R/u', $note) ?: [] as $line) {
            $line = self::normalizeLine($line);
            if ($line !== '' && $line !== self::TRUNCATION_MARK) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    private static function normalizeLine(string $line): string
    {
        return trim(preg_replace('/\s+/u', ' ', $line) ?? '');
    }
}
