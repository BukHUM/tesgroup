<?php

namespace Tests\Unit;

use App\Helpers\DateTimeHelper;
use Carbon\Carbon;
use Tests\TestCase;

class DateTimeHelperTest extends TestCase
{
    public function test_format_unix_timestamp_uses_app_timezone_not_utc(): void
    {
        config(['app.timezone' => 'Asia/Bangkok']);

        // 2026-07-04 22:42:00 +07:00 = 2026-07-04 15:42:00 UTC
        $timestamp = Carbon::parse('2026-07-04 22:42:00', 'Asia/Bangkok')->getTimestamp();

        $formatted = DateTimeHelper::formatUnixTimestamp($timestamp);

        $this->assertSame('04/07/2026 22:42', $formatted);
    }
}
