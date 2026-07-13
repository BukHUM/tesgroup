<?php

namespace Tests\Unit;

use App\Http\Middleware\EnsureMobileMenuAccess;
use Illuminate\Http\Request;
use Tests\TestCase;

class MobileMenuApiPatternTest extends TestCase
{
    public function test_factory_visit_list_maps_to_factory_visit_menu_not_factory(): void
    {
        $middleware = new EnsureMobileMenuAccess;
        $method = new \ReflectionMethod(EnsureMobileMenuAccess::class, 'resolveMenuKey');
        $method->setAccessible(true);

        $request = Request::create('/api/mobile/factory-visit/list', 'GET');

        $menuKey = $method->invoke($middleware, $request);

        $this->assertSame('factory_visit', $menuKey);
    }

    public function test_legacy_factory_transaction_maps_to_factory_menu(): void
    {
        $middleware = new EnsureMobileMenuAccess;
        $method = new \ReflectionMethod(EnsureMobileMenuAccess::class, 'resolveMenuKey');
        $method->setAccessible(true);

        $request = Request::create('/api/mobiletransaction/fac', 'GET');

        $menuKey = $method->invoke($middleware, $request);

        $this->assertSame('factory', $menuKey);
    }
}
