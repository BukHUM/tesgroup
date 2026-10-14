<?php

declare(strict_types=1);

namespace Tests\Feature\Support;

use App\Support\ThaiDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

final class ThaiDateTest extends TestCase
{
    public function test_short_date_uses_thai_month_and_buddhist_year(): void
    {
        $this->assertSame('29 ก.ย. 2569', ThaiDate::short('2026-09-29'));
        $this->assertSame('1 ม.ค. 2570', ThaiDate::short('2027-01-01'));
        $this->assertSame('31 ธ.ค. 2569', ThaiDate::short(Carbon::parse('2026-12-31')));
    }

    public function test_long_date_and_time(): void
    {
        $this->assertSame('29 กันยายน 2569', ThaiDate::long('2026-09-29'));
        $this->assertSame('29 ก.ย. 2569 14:30 น.', ThaiDate::shortDateTime('2026-09-29 14:30:00'));
        $this->assertSame('08:05 น.', ThaiDate::time('2026-09-29 08:05:00'));
    }

    public function test_converts_to_app_timezone(): void
    {
        config(['app.timezone' => 'Asia/Bangkok']);

        // 20:00 UTC = 03:00 next day in Bangkok
        $this->assertSame('30 ก.ย. 2569 03:00 น.', ThaiDate::shortDateTime(Carbon::parse('2026-09-29 20:00:00', 'UTC')));
    }

    public function test_empty_values_render_a_dash(): void
    {
        $this->assertSame(ThaiDate::EMPTY, ThaiDate::short(null));
        $this->assertSame(ThaiDate::EMPTY, ThaiDate::short(''));
    }

    public function test_carbon_macro_and_blade_directive(): void
    {
        $this->assertSame('29 ก.ย. 2569', Carbon::parse('2026-09-29')->toThaiDate());
        $this->assertSame('29 ก.ย. 2569', Blade::render("@thaidate('2026-09-29')"));
    }
}
