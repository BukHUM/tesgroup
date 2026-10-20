<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SystemToolsPageTest extends TestCase
{
    public function test_maintenance_route_points_to_unified_system_tools_page(): void
    {
        $route = Route::getRoutes()->getByName('settings.maintenance');

        $this->assertNotNull($route);
        $this->assertSame('settings/maintenance', $route->uri());
        $this->assertSame('App\Http\Controllers\SettingsController@systemTools', $route->getActionName());
        $this->assertContains('web.permission.any:maintenance,scripts,settings', $route->middleware());
    }

    public function test_legacy_scripts_index_redirects_to_scripts_tab(): void
    {
        $route = Route::getRoutes()->getByName('settings.scripts.index');

        $this->assertNotNull($route);
        $this->assertSame('settings/scripts', $route->uri());

        $response = ($route->getAction('uses'))();
        $this->assertSame(route('settings.maintenance', ['tab' => 'scripts']), $response->getTargetUrl());
    }

    public function test_script_detail_and_run_routes_remain_available(): void
    {
        $this->assertTrue(Route::has('settings.scripts.show'));
        $this->assertTrue(Route::has('settings.scripts.run'));
        $this->assertTrue(Route::has('settings.maintenance.optimize-clear'));
        $this->assertTrue(Route::has('settings.maintenance.queue-restart'));
        $this->assertTrue(Route::has('settings.clear-cache'));
    }

    public function test_system_tools_view_uses_tabs_and_both_partials(): void
    {
        $view = file_get_contents(resource_path('views/settings/system-tools.blade.php'));

        $this->assertNotFalse($view);
        $this->assertStringContainsString('<x-ui.tabs', $view);
        $this->assertStringContainsString('settings.partials.maintenance-content', $view);
        $this->assertStringContainsString('settings.scripts.partials.index-content', $view);

        $this->assertFileDoesNotExist(resource_path('views/settings/maintenance.blade.php'));
        $this->assertFileDoesNotExist(resource_path('views/settings/scripts/index.blade.php'));
        $this->assertFileExists(resource_path('views/settings/partials/maintenance-content.blade.php'));
        $this->assertFileExists(resource_path('views/settings/scripts/partials/index-content.blade.php'));
    }

    public function test_sidebar_has_single_merged_system_tools_entry(): void
    {
        $sidebar = file_get_contents(resource_path('views/layouts/partials/sidebar-nav.blade.php'));

        $this->assertNotFalse($sidebar);
        $this->assertSame(1, substr_count($sidebar, 'บำรุงรักษาและสคริปต์'));
        $this->assertStringNotContainsString("route('settings.scripts.index')", $sidebar);
    }

    public function test_script_detail_back_link_goes_to_scripts_tab(): void
    {
        $show = file_get_contents(resource_path('views/settings/scripts/show.blade.php'));

        $this->assertNotFalse($show);
        $this->assertStringContainsString("route('settings.maintenance', ['tab' => 'scripts'])", $show);
    }
}
