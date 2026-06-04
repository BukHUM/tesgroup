<?php

namespace Tests\Unit;

use App\Support\MobileMasterData;
use Tests\TestCase;

class MobileMasterDataTest extends TestCase
{
    public function test_all_positions_and_qr_return_arrays(): void
    {
        $this->assertIsArray(MobileMasterData::allPositions());
        $this->assertIsArray(MobileMasterData::tankQrCodes());
    }

    public function test_tank_qr_for_hospitals_empty_ids_is_empty(): void
    {
        $this->assertSame([], MobileMasterData::tankQrCodesForHospitals([]));
        $this->assertIsArray(MobileMasterData::tankQrCodesForHospitals([1, 1]));
    }
}
