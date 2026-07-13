<?php

namespace Tests\Unit;

use App\Services\TransactionEditHistoryService;
use PHPUnit\Framework\TestCase;

class TransactionEditHistoryServiceTest extends TestCase
{
    public function test_diff_attributes_ignores_metadata_fields(): void
    {
        $service = new TransactionEditHistoryService;
        $method = new \ReflectionMethod($service, 'diffAttributes');
        $method->setAccessible(true);

        /** @var array<string, array{0: mixed, 1: mixed}> $changes */
        $changes = $method->invoke($service, [
            'driver_id' => 10,
            'update_by' => 1,
            'time_in' => '08:00',
        ], [
            'driver_id' => 20,
            'update_by' => 2,
            'time_in' => '08:00',
        ]);

        $this->assertArrayHasKey('driver_id', $changes);
        $this->assertSame([10, 20], $changes['driver_id']);
        $this->assertArrayNotHasKey('update_by', $changes);
        $this->assertArrayNotHasKey('time_in', $changes);
    }

    public function test_build_summary_lists_old_and_new_values(): void
    {
        $service = new TransactionEditHistoryService;

        $summary = $service->buildSummary([
            [
                'label' => 'เวลาเข้า (แผน)',
                'from' => '10:00',
                'to' => '11:00',
            ],
            [
                'label' => 'คนขับ',
                'from' => 'นาย A',
                'to' => 'นาย B',
            ],
        ]);

        $this->assertSame(
            'เวลาเข้า (แผน) จาก 10:00 เป็น 11:00; คนขับ จาก นาย A เป็น นาย B',
            $summary
        );
    }

    public function test_values_equal_normalizes_time_formats(): void
    {
        $service = new TransactionEditHistoryService;
        $method = new \ReflectionMethod($service, 'valuesEqual');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($service, '10:00', '100000'));
        $this->assertTrue($method->invoke($service, '2026-06-15 00:00:00', '2026-06-15'));
    }

    public function test_format_kg_trims_trailing_zeros(): void
    {
        $service = new TransactionEditHistoryService;
        $method = new \ReflectionMethod($service, 'formatKg');
        $method->setAccessible(true);

        $this->assertSame('175 กก.', $method->invoke($service, 175.0));
        $this->assertSame('175.5 กก.', $method->invoke($service, 175.5));
    }

    public function test_action_labels_include_factory_cargo_edit(): void
    {
        $service = new TransactionEditHistoryService;
        $ref = new \ReflectionClass($service);
        $const = $ref->getConstant('ACTION_LABELS');

        $this->assertArrayHasKey('factory_cargo_edit', $const);
        $this->assertArrayHasKey('collection_weight_edit', $const);
        $this->assertArrayHasKey('factory_weight_edit_request', $const);
        $this->assertArrayHasKey('factory_visit_reopen_for_edit', $const);
        $this->assertArrayHasKey('factory_visit_approve', $const);
        $this->assertArrayHasKey('request_edit', $const);
        $this->assertArrayHasKey('approve_edit', $const);
    }
}
