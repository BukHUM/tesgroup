<?php

namespace Tests\Unit;

use App\Support\SchemaCache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaCacheTest extends TestCase
{
    public function test_has_column_is_consistent_across_calls(): void
    {
        if (! Schema::hasTable('tb_transaction')) {
            $this->markTestSkipped('tb_transaction not available in test database.');
        }

        $first = SchemaCache::hasColumn('tb_transaction', 'id');
        $second = SchemaCache::hasColumn('tb_transaction', 'driver_id');

        $this->assertTrue($first);
        $this->assertSame(
            Schema::hasColumn('tb_transaction', 'driver_id'),
            $second,
        );
    }
}
