<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileListIncludeFlags;
use Illuminate\Http\Request;
use Tests\TestCase;

class MobileListIncludeFlagsTest extends TestCase
{
    public function test_defaults_include_all(): void
    {
        $flags = MobileListIncludeFlags::fromRequest(Request::create('/', 'POST', []));
        $this->assertTrue($flags->includeHoscode);
        $this->assertTrue($flags->includeStats);
    }

    public function test_can_disable_sections(): void
    {
        $flags = MobileListIncludeFlags::fromRequest(Request::create('/', 'POST', [
            'include_hoscode' => '0',
            'include_stats' => 'false',
        ]));
        $this->assertFalse($flags->includeHoscode);
        $this->assertFalse($flags->includeStats);
    }
}
