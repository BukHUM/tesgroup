<?php

namespace Tests\Unit;

use App\Models\AuditLog;
use App\Models\TransactionRecurrenceSeries;
use PHPUnit\Framework\TestCase;

class AuditLogModelIdTest extends TestCase
{
    public function test_resolve_model_reference_uses_integer_id(): void
    {
        $model = new class extends \Illuminate\Database\Eloquent\Model
        {
            public function getKey()
            {
                return 42;
            }
        };

        [$modelId, $modelKey] = AuditLog::resolveModelReference($model);

        $this->assertSame(42, $modelId);
        $this->assertNull($modelKey);
    }

    public function test_resolve_model_reference_stores_uuid_in_model_key(): void
    {
        $uuid = 'cf9787bb-b6e5-43e1-bf5b-f744fbdd8fb6';
        $series = new TransactionRecurrenceSeries;
        $series->setRawAttributes(['id' => $uuid]);

        [$modelId, $modelKey] = AuditLog::resolveModelReference($series);

        $this->assertNull($modelId);
        $this->assertSame($uuid, $modelKey);
    }
}
