<?php

namespace Tests\Unit;

use App\Support\FeedbackAttachmentFilename;
use Carbon\Carbon;
use Tests\TestCase;

class FeedbackAttachmentFilenameTest extends TestCase
{
    public function test_make_formats_ticket_sequence_and_timestamp(): void
    {
        $at = Carbon::parse('2026-05-26 14:30:52', config('app.timezone'));

        $name = FeedbackAttachmentFilename::make(142, 2, 'jpg', $at);

        $this->assertSame('FB-142-02-20260526-143052.jpg', $name);
    }

    public function test_make_normalizes_extension(): void
    {
        $at = Carbon::parse('2026-05-26 09:00:00', config('app.timezone'));

        $name = FeedbackAttachmentFilename::make(1, 1, '.PDF', $at);

        $this->assertSame('FB-1-01-20260526-090000.pdf', $name);
    }
}
