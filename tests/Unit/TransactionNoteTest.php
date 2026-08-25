<?php

namespace Tests\Unit;

use App\Support\TransactionNote;
use Tests\TestCase;

class TransactionNoteTest extends TestCase
{
    public function test_appends_line_when_within_limit(): void
    {
        $note = TransactionNote::appendLine('หมายเหตุเดิม', 'บรรทัดใหม่');

        $this->assertSame("หมายเหตุเดิม\nบรรทัดใหม่", $note);
    }

    public function test_returns_line_only_when_existing_is_empty(): void
    {
        $this->assertSame('บรรทัดใหม่', TransactionNote::appendLine(null, 'บรรทัดใหม่'));
        $this->assertSame('บรรทัดใหม่', TransactionNote::appendLine('   ', 'บรรทัดใหม่'));
    }

    public function test_keeps_newest_lines_within_column_limit(): void
    {
        $existing = implode("\n", [
            str_repeat('ก', 100),
            str_repeat('ข', 100),
        ]);

        $note = TransactionNote::appendLine($existing, str_repeat('ค', 100));

        $this->assertLessThanOrEqual(TransactionNote::MAX_LENGTH, mb_strlen($note));
        $this->assertStringContainsString(str_repeat('ค', 100), $note);
        $this->assertStringContainsString(str_repeat('ข', 100), $note);
        $this->assertStringNotContainsString(str_repeat('ก', 100), $note);
        $this->assertStringStartsWith('…', $note);
    }

    public function test_truncates_single_line_longer_than_limit(): void
    {
        $note = TransactionNote::appendLine('หมายเหตุเดิม', str_repeat('ค', 400));

        $this->assertSame(TransactionNote::MAX_LENGTH, mb_strlen($note));
        $this->assertSame(str_repeat('ค', TransactionNote::MAX_LENGTH), $note);
    }

    public function test_does_not_stack_truncation_marks(): void
    {
        $note = TransactionNote::appendLine("…\n".str_repeat('ข', 200), str_repeat('ค', 100));

        $this->assertLessThanOrEqual(TransactionNote::MAX_LENGTH, mb_strlen($note));
        $this->assertSame(1, mb_substr_count($note, '…'));
    }

    public function test_flattens_line_breaks_inside_appended_line(): void
    {
        $note = TransactionNote::appendLine('', "บรรทัด\nใหม่");

        $this->assertSame('บรรทัด ใหม่', $note);
    }
}
