<?php

declare(strict_types=1);

namespace Tests\Feature\Navigation;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** config/navigation.php must only reference real routes and valid, unique keys. */
final class NavigationConfigTest extends TestCase
{
    public function test_every_menu_route_exists_and_keys_are_valid(): void
    {
        $keys = [];
        $missing = [];

        foreach (config('navigation') as $entry) {
            $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $entry['key']);
            $keys[] = $entry['key'];

            foreach ($entry['items'] ?? [$entry] as $item) {
                if (! Route::has($item['route'])) {
                    $missing[] = $item['route'];
                }
            }
        }

        $this->assertSame(array_unique($keys), $keys, 'Navigation keys must be unique.');

        // Icon rail: every top-level entry needs its own icon, and every icon must exist in the icon set.
        $icons = array_column(config('navigation'), 'icon');
        $this->assertCount(count(config('navigation')), $icons, 'Every top-level link and group needs an icon.');
        $this->assertSame(array_unique($icons), $icons, 'Top-level icons must be distinct.');

        foreach (config('navigation') as $entry) {
            foreach ([$entry, ...($entry['items'] ?? [])] as $node) {
                if (isset($node['icon'])) {
                    $this->assertStringContainsString('<svg', svg('heroicon-o-'.$node['icon'])->toHtml(), "Icon [{$node['icon']}] not found in the icon set.");
                }
            }
        }
        $this->assertSame([], $missing, 'Routes in config/navigation.php not found: '.implode(', ', $missing));
    }
}
