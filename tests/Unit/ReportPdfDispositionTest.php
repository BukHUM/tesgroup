<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\ReportPdfDisposition;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReportPdfDispositionTest extends TestCase
{
    #[Test]
    public function default_is_browser_preview(): void
    {
        $this->assertFalse(ReportPdfDisposition::wantsDownload(Request::create('/pdf', 'GET')));
        $this->assertFalse(ReportPdfDisposition::wantsDownload(Request::create('/pdf?inline=1', 'GET')));
    }

    #[Test]
    public function download_query_forces_attachment(): void
    {
        $this->assertTrue(ReportPdfDisposition::wantsDownload(Request::create('/pdf?download=1', 'GET')));
        $this->assertTrue(ReportPdfDisposition::wantsDownload(Request::create('/pdf?inline=0', 'GET')));
    }
}
