<?php

declare(strict_types=1);

namespace Tests\Feature\Support;

use App\Support\PerPage;
use Illuminate\Http\Request;
use Tests\TestCase;

final class PerPageTest extends TestCase
{
    public function test_defaults_to_20(): void
    {
        $this->assertSame(20, PerPage::fromRequest(Request::create('/orders')));
    }

    public function test_accepts_whitelisted_values(): void
    {
        foreach ([20, 40, 50, 100] as $size) {
            $this->assertSame($size, PerPage::fromRequest(Request::create('/orders', 'GET', ['per_page' => $size])));
        }
    }

    public function test_rejects_values_outside_the_whitelist(): void
    {
        foreach (['1000', '0', '-5', 'abc', '25'] as $value) {
            $this->assertSame(20, PerPage::fromRequest(Request::create('/orders', 'GET', ['per_page' => $value])));
        }
    }
}
