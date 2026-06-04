<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\MobileMasterDataController;
use App\Support\MobileMasterData;
use Illuminate\Http\Request;
use Tests\TestCase;

class MobileMasterDataQrScopeTest extends TestCase
{
    public function test_tank_qr_empty_hospital_ids_returns_empty_array(): void
    {
        $this->assertSame([], MobileMasterData::tankQrCodesForHospitals([]));
        $this->assertSame([], MobileMasterData::tankQrCodes());
    }

    public function test_sync_qr_rejects_missing_hospital_ids(): void
    {
        $controller = app(MobileMasterDataController::class);
        $response = $controller->syncQr(Request::create('/api/mobile/sync/qr', 'POST'));
        $payload = $response->getData(true);

        $this->assertSame('false', $payload['fnsuccess'] ?? null);
        $this->assertSame([], $payload['qr'] ?? null);
    }
}
