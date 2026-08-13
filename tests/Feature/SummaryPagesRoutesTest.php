<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SummaryPagesRoutesTest extends TestCase
{
    public function test_line_id_and_mobile_device_summary_routes_exist(): void
    {
        $this->assertTrue(Route::has('hospitals.line-ids'));
        $this->assertTrue(Route::has('users.mobile-devices'));

        $uris = collect(Route::getRoutes())->map(fn ($r) => $r->uri())->all();
        $this->assertContains('hospitals/line-ids', $uris);
        $this->assertContains('users/mobile-devices', $uris);
    }

    public function test_collection_cancel_request_web_and_api_routes_exist(): void
    {
        $this->assertTrue(Route::has('collection-cancel-requests.index'));
        $this->assertTrue(Route::has('collection-cancel-requests.approve'));
        $this->assertTrue(Route::has('collection-cancel-requests.reject'));

        $uris = collect(Route::getRoutes())->map(fn ($r) => $r->uri())->all();
        $this->assertContains('collection-cancel-requests', $uris);
        $this->assertContains('api/mobile/collection-cancel-requests', $uris);
        $this->assertContains('api/mobile/collection-cancel-requests/{id}/approve', $uris);
        $this->assertContains('api/mobile/collection-cancel-requests/{id}/reject', $uris);
        $this->assertContains('api/deltanknoscanqrcode', $uris);
    }

    public function test_get_user_login_accepts_post_for_device_meta(): void
    {
        $match = collect(Route::getRoutes())->first(function ($route) {
            return $route->uri() === 'api/auth/getUserLogin'
                && in_array('POST', $route->methods(), true)
                && in_array('GET', $route->methods(), true);
        });

        $this->assertNotNull($match);
    }

    public function test_line_id_summary_view_wires_profile_lightbox(): void
    {
        $view = file_get_contents(resource_path('views/hospitals/line-ids.blade.php'));
        $avatar = file_get_contents(resource_path('views/hospitals/partials/line-profile-avatar.blade.php'));
        $init = file_get_contents(resource_path('views/hospitals/partials/line-profile-lightbox-init.blade.php'));

        $this->assertNotFalse($view);
        $this->assertNotFalse($avatar);
        $this->assertNotFalse($init);
        $this->assertStringContainsString('line-profile-avatar', $view);
        $this->assertStringContainsString('line-profile-lightbox-init', $view);
        $this->assertStringContainsString('initLineProfileLightbox', $init);
        $this->assertStringContainsString('referrerpolicy="no-referrer"', $init);
    }
}
