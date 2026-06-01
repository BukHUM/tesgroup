<?php

namespace Tests\Unit;

use App\Support\TransactionPersonnelPayload;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionPersonnelPayloadTest extends TestCase
{
    #[Test]
    public function from_request_accepts_workers_json_string(): void
    {
        $request = Request::create('/', 'POST', [
            'driver_id' => '10',
            'workers' => json_encode(['1' => 101, '2' => 102]),
        ]);

        $payload = TransactionPersonnelPayload::fromRequest($request);

        $this->assertSame(10, $payload['driver_id']);
        $this->assertSame([1 => 101, 2 => 102], $payload['workers']);
    }

    #[Test]
    public function from_request_accepts_workers_array(): void
    {
        $request = Request::create('/', 'POST', [
            'driver_id' => 5,
            'workers' => [1 => 11, 3 => 33],
        ]);

        $payload = TransactionPersonnelPayload::fromRequest($request);

        $this->assertSame(5, $payload['driver_id']);
        $this->assertSame([1 => 11, 3 => 33], $payload['workers']);
    }

    #[Test]
    public function from_request_falls_back_to_worker_id_fields(): void
    {
        $request = Request::create('/', 'POST', [
            'driver_id' => 7,
            'worker_id1' => 21,
            'worker_id3' => 23,
        ]);

        $payload = TransactionPersonnelPayload::fromRequest($request);

        $this->assertSame(7, $payload['driver_id']);
        $this->assertSame([1 => 21, 3 => 23], $payload['workers']);
    }

    #[Test]
    public function from_request_accepts_three_worker_slots(): void
    {
        $request = Request::create('/', 'POST', [
            'driver_id' => 7,
            'worker_id1' => 11,
            'worker_id2' => 12,
            'worker_id3' => 13,
        ]);

        $payload = TransactionPersonnelPayload::fromRequest($request);

        $this->assertSame([1 => 11, 2 => 12, 3 => 13], $payload['workers']);
    }
}
