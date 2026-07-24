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

    public function test_factory_visit_open_is_not_plant_staff_only(): void
    {
        $middleware = new EnsureMobileMenuAccess;
        $method = new \ReflectionMethod(EnsureMobileMenuAccess::class, 'isFactoryVisitPlantStaffOnlyPath');
        $method->setAccessible(true);

        $open = Request::create('/api/mobile/factory-visit/open', 'POST');
        $weigh = Request::create('/api/mobile/factory-visit/12/weigh-gross', 'POST');
        $approve = Request::create('/api/mobile/factory-visit/12/approve', 'POST');
        $cargo = Request::create('/api/mobile/factory-visit/12/cargo-weights/99', 'POST');

        $this->assertFalse($method->invoke($middleware, $open));
        $this->assertFalse($method->invoke($middleware, $weigh));
        $this->assertTrue($method->invoke($middleware, $approve));
        $this->assertTrue($method->invoke($middleware, $cargo));
    }
}
