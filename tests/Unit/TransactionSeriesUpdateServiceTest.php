<?php

namespace Tests\Unit;

use App\Services\TransactionSeriesUpdateService;
use App\Support\TransactionPersonnelPayload;
use PHPUnit\Framework\TestCase;

class TransactionSeriesUpdateServiceTest extends TestCase
{
    public function test_bulk_sync_fields_include_personnel_and_time(): void
    {
        $fields = TransactionSeriesUpdateService::BULK_SYNC_FIELDS;

        $this->assertContains('driver_id', $fields);
        $this->assertContains('car_id', $fields);
        $this->assertContains('time_in', $fields);
        $this->assertContains('time_out', $fields);
        $this->assertNotContains('workers', $fields);
        $this->assertNotContains('worker_id1', $fields);
        $this->assertNotContains('doc_date', $fields);
        $this->assertNotContains('hospital_id', $fields);
    }

    public function test_scopes_are_defined(): void
    {
        $this->assertSame(['single', 'this_and_following'], TransactionSeriesUpdateService::SCOPES);
    }

    public function test_personnel_payload_strip_removes_non_column_keys(): void
    {
        $payload = TransactionPersonnelPayload::stripFrom([
            'driver_id' => 5,
            'car_id' => 9,
            'workers' => [1 => 10, 2 => 11],
            'worker_id1' => 10,
            'worker_id2' => 11,
            'time_in' => '090000',
        ]);

        $this->assertSame(5, $payload['driver_id']);
        $this->assertSame(9, $payload['car_id']);
        $this->assertSame('090000', $payload['time_in']);
        $this->assertArrayNotHasKey('workers', $payload);
        $this->assertArrayNotHasKey('worker_id1', $payload);
        $this->assertArrayNotHasKey('worker_id2', $payload);
    }
}
