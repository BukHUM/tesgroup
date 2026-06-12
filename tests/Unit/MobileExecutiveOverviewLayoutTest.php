<?php

namespace Tests\Unit;

use App\Models\Dashboard;
use App\Support\MobileHomeLayoutDefinition;
use Tests\TestCase;

class MobileExecutiveOverviewLayoutTest extends TestCase
{
    public function test_executive_preset_uses_executive_overview_not_collection_stats(): void
    {
        $layout = MobileHomeLayoutDefinition::presetForCode(Dashboard::CODE_EXECUTIVE);

        $this->assertContains('executive_overview', $layout['widgets']);
        $this->assertNotContains('collection_stats', $layout['widgets']);
    }

    public function test_executive_overview_is_valid_widget_key(): void
    {
        $this->assertContains('executive_overview', MobileHomeLayoutDefinition::WIDGET_KEYS);
    }

    public function test_default_dashboard_preset_excludes_collection_stats(): void
    {
        $layout = MobileHomeLayoutDefinition::presetForCode(Dashboard::CODE_DEFAULT);

        $this->assertNotContains('collection_stats', $layout['widgets']);
        $this->assertNotContains('executive_overview', $layout['widgets']);
    }
}
