<?php

namespace Tests\Feature;

use Tests\TestCase;

class SystemToolsUiRulesTest extends TestCase
{
    private function readView(string $path): string
    {
        $contents = file_get_contents(resource_path($path));
        $this->assertNotFalse($contents);

        return $contents;
    }

    public function test_audit_log_uses_kit_tabs_table_and_pagination(): void
    {
        $view = $this->readView('views/settings/audit-log.blade.php');

        $this->assertStringContainsString('<x-ui.tabs', $view);
        $this->assertStringContainsString('<x-ui.table', $view);
        $this->assertStringContainsString('<x-ui.pagination', $view);
        $this->assertStringContainsString('ThaiDate::short', $view);
        $this->assertStringNotContainsString('focus:ring-blue-500', $view);
        $this->assertStringNotContainsString('bg-gradient-to-br', $view);
        // วันที่ที่แสดงในตาราง/การตั้งค่าต้องเป็น พ.ศ. ผ่าน ThaiDate (ช่องเลือกวันของ flatpickr ใช้รูปแบบกรอก d/m/Y คู่กับค่า ISO ใน hidden input)
        $this->assertStringContainsString('ThaiDate::shortDateTime', $view);
    }

    public function test_audit_log_settings_sections_are_collapsible_panels(): void
    {
        $view = $this->readView('views/settings/audit-log.blade.php');
        $appLog = $this->readView('views/settings/partials/application-log-management.blade.php');
        $autoFeedback = $this->readView('views/settings/partials/audit-log-auto-feedback.blade.php');

        $this->assertStringContainsString('key="settings.audit-log.retention"', $view);
        $this->assertStringContainsString('key="settings.audit-log.app-log"', $appLog);
        $this->assertStringContainsString('key="settings.audit-log.auto-feedback"', $autoFeedback);
        $this->assertStringContainsString('form-control', $appLog);
        $this->assertStringNotContainsString('focus:ring-blue-500', $appLog);
    }

    public function test_audit_controller_uses_tab_selection_and_per_page(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/SettingsController.php'));

        $this->assertNotFalse($controller);
        $this->assertStringContainsString('TabSelection::resolve($auditTabs', $controller);
        $this->assertStringContainsString('PerPage::fromRequest($request)', $controller);
    }

    public function test_app_css_defines_kit_button_and_badge_classes(): void
    {
        // app.css imports only a subset of ui-kit.css — kit classes used in views must be copied there.
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertNotFalse($css);
        $this->assertStringContainsString('.btn-primary', $css);
        $this->assertStringContainsString('.btn-secondary', $css);
        $this->assertStringContainsString('.btn-danger', $css);
        $this->assertStringContainsString('.badge-success', $css);
        $this->assertStringContainsString('.badge-muted', $css);
    }

    public function test_maintenance_has_no_gradients_or_off_token_violet(): void
    {
        $view = $this->readView('views/settings/partials/maintenance-content.blade.php');

        $this->assertStringNotContainsString('linear-gradient', $view);
        $this->assertStringNotContainsString('7c3aed', $view);
        $this->assertStringNotContainsString('1f6f67', $view);
        $this->assertStringContainsString("'#1e88e5'", $view);
        $this->assertStringNotContainsString('maint-btn', $view);
        $this->assertStringContainsString('btn btn-primary', $view);
    }

    public function test_scripts_list_has_no_glass_or_rainbow_accents(): void
    {
        $view = $this->readView('views/settings/scripts/partials/index-content.blade.php');

        $this->assertStringNotContainsString('backdrop-blur', $view);
        $this->assertStringNotContainsString('bg-violet-600', $view);
        $this->assertStringNotContainsString('bg-rose-600', $view);
        $this->assertStringNotContainsString('bg-sky-600', $view);
        $this->assertStringContainsString('bg-brand-600', $view);
        $this->assertStringContainsString('form-control pl-9', $view);
    }
}
