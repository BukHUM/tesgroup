<?php

namespace Tests\Unit;

use App\Services\NotificationRuleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationRuleServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (! in_array(env('DB_CONNECTION'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Notification rule DB tests require MySQL (sqlite migrations incompatible).');
        }

        parent::setUp();
    }

    public function test_seed_defaults_and_is_enabled(): void
    {
        $service = app(NotificationRuleService::class);
        $inserted = $service->seedDefaults();

        $this->assertGreaterThan(0, $inserted);
        $this->assertTrue($service->isEnabled('transaction_created', 'web'));
        $this->assertFalse($service->isEnabled('transaction_created', 'email'));
        $this->assertTrue($service->isEnabled('backup_failed', 'email'));
    }

    public function test_upsert_toggles_rule(): void
    {
        $service = app(NotificationRuleService::class);
        $service->seedDefaults();

        $service->upsert('transaction_created', 'email', [
            'enabled' => true,
            'recipient_mode' => 'permission',
            'recipient_payload' => ['permissions' => ['settings']],
        ]);

        $this->assertTrue($service->isEnabled('transaction_created', 'email'));
    }
}
