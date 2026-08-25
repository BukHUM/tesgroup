<?php

namespace Tests\Unit;

use App\Support\BacklogMergeNote;
use App\Support\TransactionNote;
use Tests\TestCase;

class BacklogMergeNoteTest extends TestCase
{
    public function test_single_source_keeps_full_detail(): void
    {
        $line = BacklogMergeNote::line(
            [BacklogMergeNote::refLabel('TN-2608210006', '21/08')],
            'Pavis Khunthungthong',
            'ลูกค้าเลื่อนนัด',
            null,
            '2026-08-24 08:59',
        );

        $this->assertSame(
            '[รวมรายการ] จาก TN-2608210006 (21/08) โดย Pavis Khunthungthong เมื่อ 2026-08-24 08:59 (ลูกค้าเลื่อนนัด)',
            $line
        );
    }

    public function test_batch_collapses_into_one_line_within_column_limit(): void
    {
        $refs = [];
        foreach (range(1, 12) as $day) {
            $refs[] = BacklogMergeNote::refLabel(sprintf('TN-26082%05d', $day), sprintf('%02d/08', $day));
        }

        $line = BacklogMergeNote::line($refs, 'Pavis Khunthungthong', 'ลูกค้าเลื่อนนัด', null, '2026-08-24 08:59');

        $this->assertLessThanOrEqual(TransactionNote::MAX_LENGTH, mb_strlen($line));
        $this->assertStringNotContainsString("\n", $line);
        $this->assertSame(1, mb_substr_count($line, '[รวมรายการ]'));
        $this->assertStringContainsString($refs[0], $line);
        $this->assertStringContainsString('และอีก 6 รายการ', $line);
        $this->assertStringContainsString('(ลูกค้าเลื่อนนัด)', $line);
    }

    public function test_shrinks_ref_list_to_fit_remaining_space(): void
    {
        $refs = [];
        foreach (range(1, 7) as $day) {
            $refs[] = BacklogMergeNote::refLabel(sprintf('TN-26082%05d', $day), sprintf('%02d/08', $day));
        }

        $existing = 'ห้ามเข้าก่อน 09:00 — โทรแจ้งเจ้าหน้าที่ก่อนถึง';
        $budget = TransactionNote::MAX_LENGTH - mb_strlen($existing) - 1;

        $line = BacklogMergeNote::line($refs, 'Pavis Khunthungthong', 'ลูกค้าเลื่อนนัด', null, '2026-08-24 08:59', $budget);
        $note = TransactionNote::appendLine($existing, $line);

        $this->assertLessThanOrEqual($budget, mb_strlen($line));
        $this->assertLessThanOrEqual(TransactionNote::MAX_LENGTH, mb_strlen($note));
        // หมายเหตุเดิมของเจ้าหน้าที่ต้องไม่ถูกตัดออก
        $this->assertStringStartsWith($existing, $note);
        $this->assertStringContainsString('และอีก', $line);
    }

    public function test_truncates_long_reason_note(): void
    {
        $line = BacklogMergeNote::line(
            [BacklogMergeNote::refLabel('TN-2608210006', '21/08')],
            'Pavis',
            'อื่น ๆ',
            str_repeat('ก', 300),
            '2026-08-24 08:59',
        );

        $this->assertStringContainsString(str_repeat('ก', 80), $line);
        $this->assertStringNotContainsString(str_repeat('ก', 81), $line);
    }

    public function test_returns_empty_line_without_refs(): void
    {
        $this->assertSame('', BacklogMergeNote::line([], 'Pavis', 'อื่น ๆ', null, '2026-08-24 08:59'));
    }

    public function test_ref_label_falls_back_when_doc_date_missing(): void
    {
        $this->assertSame('#75896544 (-)', BacklogMergeNote::refLabel('#75896544', null));
    }
}
