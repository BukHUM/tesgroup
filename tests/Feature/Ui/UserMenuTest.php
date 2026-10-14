<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class UserMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_menu_has_account_items_and_a_post_logout(): void
    {
        Route::get('/_test/profile', fn () => 'ok')->name('profile.edit');
        Route::post('/_test/logout', fn () => 'ok')->name('logout');
        config(['user_menu' => [
            ['label' => 'โปรไฟล์', 'route' => 'profile.edit'],
            ['label' => 'ไม่มี route นี้', 'route' => 'does.not.exist'],
        ]]);

        $user = User::factory()->create(['name' => 'สมชาย ใจดี', 'email' => 'somchai@example.com']);
        $this->actingAs($user);

        $html = Blade::render('<x-user-menu :user="$user" />', ['user' => $user]);

        $this->assertStringContainsString('aria-haspopup="menu"', $html);
        $this->assertStringContainsString('somchai@example.com', $html);
        $this->assertStringContainsString('โปรไฟล์', $html);
        $this->assertStringNotContainsString('ไม่มี route นี้', $html);
        $this->assertMatchesRegularExpression('#<form method="POST" action="[^"]*/_test/logout">\s*<input type="hidden" name="_token"#', $html);
        $this->assertStringContainsString('ออกจากระบบ', $html);
    }

    public function test_sidebar_and_shell_follow_the_layout_rules(): void
    {
        $sidebar = file_get_contents(resource_path('views/components/sidebar.blade.php'));
        $layout = file_get_contents(resource_path('views/components/layouts/app.blade.php'));

        $this->assertStringNotContainsString("route('logout')", $sidebar, 'Logout belongs in the user menu, not the sidebar.');
        $this->assertDoesNotMatchRegularExpression('/<main[^>]*\bmax-w-/', $layout, '<main> must not be width-limited.');
        $this->assertMatchesRegularExpression('/<header[^>]*\bpage-gutter\b/', $layout);
        $this->assertMatchesRegularExpression('/<main[^>]*\bpage-gutter\b/', $layout);
    }
}
