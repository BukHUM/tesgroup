<?php

namespace Tests\Unit;

use Tests\TestCase;

class TransactionPerformanceServiceFilterCacheTest extends TestCase
{
    public function test_report_blades_do_not_query_models_inline(): void
    {
        foreach ([
            resource_path('views/reports/daily.blade.php'),
            resource_path('views/reports/monthly.blade.php'),
            resource_path('views/reports/waste-type.blade.php'),
            resource_path('views/reports/performance.blade.php'),
        ] as $path) {
            $contents = file_get_contents($path);
            $this->assertStringNotContainsString(
                'Hospital::active()',
                $contents,
                basename($path).' still queries Hospital in Blade'
            );
            $this->assertStringNotContainsString(
                'Factory::active()',
                $contents,
                basename($path).' still queries Factory in Blade'
            );
            $this->assertStringContainsString(
                '@foreach($hospitals as $hospital)',
                $contents,
                basename($path).' should iterate $hospitals from controller'
            );
            $this->assertStringContainsString(
                '@foreach($factories as $factory)',
                $contents,
                basename($path).' should iterate $factories from controller'
            );
        }
    }

    public function test_admin_layout_does_not_load_global_cdn_assets(): void
    {
        $contents = file_get_contents(resource_path('views/layouts/app.blade.php'));

        $this->assertStringNotContainsString('cdnjs.cloudflare.com/ajax/libs/font-awesome', $contents);
        $this->assertStringNotContainsString('cdn.jsdelivr.net/npm/chart.js', $contents);
        $this->assertStringNotContainsString('cdn.jsdelivr.net/npm/sweetalert2', $contents);
        $this->assertStringNotContainsString('fonts.googleapis.com', $contents);
        $this->assertStringContainsString('x-data="adminShell"', $contents);
        $this->assertStringContainsString('tes-nav-progress', $contents);
    }

    public function test_admin_shell_modules_exist(): void
    {
        foreach ([
            resource_path('js/admin/shell.js'),
            resource_path('js/admin/notifications.js'),
            resource_path('js/admin/global-search.js'),
            resource_path('js/admin/nav-submenus.js'),
            resource_path('js/admin/list-search-suggest.js'),
            resource_path('js/pages/chart.js'),
        ] as $path) {
            $this->assertFileExists($path);
        }

        $appJs = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("import './admin/shell'", $appJs);
        $this->assertStringContainsString('@fontsource/prompt', $appJs);
    }
}
