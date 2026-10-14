<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\GlobalSearchService;
use ReflectionMethod;
use Tests\TestCase;

final class GlobalSearchHighlightTest extends TestCase
{
    public function test_highlight_escapes_html_before_wrapping_mark(): void
    {
        $service = app(GlobalSearchService::class);
        $method = new ReflectionMethod(GlobalSearchService::class, 'highlightText');
        $method->setAccessible(true);

        $html = $method->invoke($service, '<script>alert(1)</script> Hospital', 'Hospital');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('<mark', $html);
        $this->assertStringContainsString('Hospital', $html);
    }
}
