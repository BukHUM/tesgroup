<?php

namespace Tests\Unit;

use Tests\TestCase;

class DropdownKeyboardNavWiringTest extends TestCase
{
    public function test_shared_helper_is_exposed_from_vite_module(): void
    {
        $js = file_get_contents(resource_path('js/admin/dropdown-keyboard-nav.js'));
        $this->assertStringContainsString('export function attachDropdownKeyboardNav', $js);
        $this->assertStringContainsString('window.tesAttachDropdownKeyboardNav', $js);
    }

    public function test_transaction_create_searchable_dropdowns_wire_keyboard_nav(): void
    {
        $blade = file_get_contents(resource_path('views/transactions/partials/create-scripts.blade.php'));
        $this->assertStringContainsString('tesAttachDropdownKeyboardNav', $blade);
        $this->assertStringContainsString('onOpen: openAndRenderSuggestions', $blade);
        $this->assertStringContainsString('getOptions: function ()', $blade);
    }

    public function test_layout_includes_keyboard_nav_fallback(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringContainsString('partials.tes-dropdown-keyboard-nav', $layout);
    }

    public function test_other_custom_dropdowns_wire_keyboard_nav(): void
    {
        $files = [
            resource_path('views/transactions/index.blade.php'),
            resource_path('views/settings/audit-log.blade.php'),
            resource_path('views/hospitals/partials/factory-field-script.blade.php'),
            resource_path('views/partials/filter-multi-select.blade.php'),
            resource_path('views/partials/bind-searchable-route-dropdown-script.blade.php'),
            resource_path('views/partials/bind-searchable-hospital-dropdown-script.blade.php'),
            resource_path('views/partials/bind-searchable-filter-dropdown-script.blade.php'),
        ];

        foreach ($files as $file) {
            $this->assertFileExists($file);
            $this->assertStringContainsString(
                'tesAttachDropdownKeyboardNav',
                (string) file_get_contents($file),
                'Missing keyboard nav wiring in '.$file
            );
        }
    }
}
