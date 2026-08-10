<?php

namespace Tests\Unit;

use App\Filament\Pages\ManageCorporateSiteSettings;
use App\Support\CmsPageTitle;
use Illuminate\Http\Request;
use Tests\TestCase;

class CmsPageTitleTest extends TestCase
{
    public function test_resolves_title_from_filament_page_route(): void
    {
        $route = app('router')->getRoutes()->getByName('filament.cms.pages.manage-corporate-site-settings');
        $this->assertNotNull($route);

        $request = Request::create(ManageCorporateSiteSettings::getUrl(), 'GET');
        $request->setRouteResolver(fn () => $route);
        app()->instance('request', $request);

        $this->assertSame('ตั้งค่าเว็บไซต์บริษัท', CmsPageTitle::current());
    }
}
