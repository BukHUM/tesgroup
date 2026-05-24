<?php

namespace Tests\Unit;

use App\Services\TransactionSeriesUpdateService;
use PHPUnit\Framework\TestCase;

class TransactionSeriesUpdateServiceTest extends TestCase
{
    public function test_bulk_sync_fields_include_personnel_and_time(): void
    {
        $fields = TransactionSeriesUpdateService::BULK_SYNC_FIELDS;

        $this->assertContains('driver_id', $fields);
        $this->assertContains('worker_id1', $fields);
        $this->assertContains('time_in', $fields);
        $this->assertContains('time_out', $fields);
        $this->assertNotContains('doc_date', $fields);
        $this->assertNotContains('hospital_id', $fields);
    }

    public function test_scopes_are_defined(): void
    {
        $this->assertSame(['single', 'this_and_following'], TransactionSeriesUpdateService::SCOPES);
    }
}
