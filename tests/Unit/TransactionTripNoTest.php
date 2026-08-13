<?php

namespace Tests\Unit;

use App\Http\Controllers\TransactionController;
use App\Models\Transaction;
use App\Services\TransactionPerformanceService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionTripNoTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[Test]
    public function normalize_trip_no_clamps_to_one_through_five(): void
    {
        $this->assertSame(1, Transaction::normalizeTripNo(null));
        $this->assertSame(1, Transaction::normalizeTripNo(0));
        $this->assertSame(1, Transaction::normalizeTripNo(1));
        $this->assertSame(2, Transaction::normalizeTripNo('2'));
        $this->assertSame(5, Transaction::normalizeTripNo(5));
        $this->assertSame(1, Transaction::normalizeTripNo(6));
        $this->assertSame(1, Transaction::normalizeTripNo(-1));
    }

    #[Test]
    public function payload_includes_trip_no_when_column_exists(): void
    {
        if (! Schema::hasTable('tb_transaction')) {
            Schema::create('tb_transaction', function (Blueprint $table) {
                $table->id();
                $table->unsignedTinyInteger('trip_no')->default(1);
                $table->timestamps();
            });
        } elseif (! Schema::hasColumn('tb_transaction', 'trip_no')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                $table->unsignedTinyInteger('trip_no')->default(1);
            });
        }

        SchemaCache::reset();
        $this->assertTrue(Transaction::hasTripNoColumn());

        $performance = Mockery::mock(TransactionPerformanceService::class);
        $controller = new TransactionController($performance);
        $method = new \ReflectionMethod($controller, 'transactionPayloadFromRequest');
        $method->setAccessible(true);

        $request = Request::create('/transactions', 'POST', [
            'hospital_id' => 1,
            'route_parent_zone_id' => 1,
            'factory_id' => 1,
            'driver_id' => 1,
            'waste_type_id' => 1,
            'tankcar' => 'Y',
            'time_in' => '08:00',
            'car_id' => 9,
            'trip_no' => 2,
        ]);

        /** @var array<string, mixed> $payload */
        $payload = $method->invoke($controller, $request);

        $this->assertSame(2, $payload['trip_no']);
    }
}
