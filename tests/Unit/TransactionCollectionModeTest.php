<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Support\TransactionCollectionMode;
use PHPUnit\Framework\TestCase;

class TransactionCollectionModeTest extends TestCase
{
    public function test_is_bag_only_for_n_only(): void
    {
        $this->assertTrue(TransactionCollectionMode::isBagOnly('N'));
        $this->assertFalse(TransactionCollectionMode::isBagOnly('Y'));
        $this->assertFalse(TransactionCollectionMode::isBagOnly('X'));
    }

    public function test_requires_departure_tank_scan_only_for_full_load(): void
    {
        $this->assertTrue(TransactionCollectionMode::requiresDepartureTankScan('Y'));
        $this->assertFalse(TransactionCollectionMode::requiresDepartureTankScan('N'));
        $this->assertFalse(TransactionCollectionMode::requiresDepartureTankScan('X'));
        $this->assertFalse(TransactionCollectionMode::requiresDepartureTankScan(null));
    }

    public function test_web_tankcar_label_matches_collection_form(): void
    {
        $this->assertSame('ขยะโยน', TransactionCollectionMode::webTankcarLabel('N'));
        $this->assertSame('ต้องนำถังขึ้นรถ', TransactionCollectionMode::webTankcarLabel('Y'));
        $this->assertSame('นำถังขึ้นรถ (บางถัง)', TransactionCollectionMode::webTankcarLabel('X'));
        $this->assertSame('ไม่ระบุ', TransactionCollectionMode::webTankcarLabel(null));
    }

    public function test_index_list_tankcar_label_is_short(): void
    {
        $this->assertSame('ขยะโยน', TransactionCollectionMode::indexListTankcarLabel('N'));
        $this->assertSame('นำถังขึ้นรถ', TransactionCollectionMode::indexListTankcarLabel('Y'));
        $this->assertSame('นำถังขึ้นรถบางถัง', TransactionCollectionMode::indexListTankcarLabel('X'));
        $this->assertSame('ไม่ระบุ', TransactionCollectionMode::indexListTankcarLabel(''));
    }

    public function test_tankcar_options_and_normalize_default_to_bag_mode(): void
    {
        $this->assertSame([
            'N' => '1. ขยะโยน',
            'Y' => '2. ต้องนำถังขึ้นรถ',
            'X' => '3. นำถังขึ้นรถ-บางถัง',
        ], TransactionCollectionMode::tankcarOptions());

        $this->assertSame('X', TransactionCollectionMode::normalizeTankcar('x'));
        $this->assertSame('Y', TransactionCollectionMode::normalizeTankcar(' Y '));
        $this->assertSame('N', TransactionCollectionMode::normalizeTankcar(null));
        $this->assertSame('N', TransactionCollectionMode::normalizeTankcar(''));
        $this->assertSame('N', TransactionCollectionMode::normalizeTankcar('Z'));
    }

    public function test_hospital_resolved_default_tankcar_falls_back_to_bag_mode(): void
    {
        $this->assertSame('N', (new Hospital)->resolvedDefaultTankcar());
        $this->assertSame('Y', (new Hospital(['default_tankcar' => 'y']))->resolvedDefaultTankcar());
        $this->assertSame('X', (new Hospital(['default_tankcar' => 'X']))->resolvedDefaultTankcar());
    }

    public function test_bag_count_from_label(): void
    {
        $this->assertSame('ขยะโยน', TransactionCollectionMode::bagRoundLabel(1));
        $this->assertSame('ขยะโยน x3', TransactionCollectionMode::bagRoundLabel(3));
        $this->assertSame(3, TransactionCollectionMode::bagCountFromLabel('ถุงติดเชื้อ x3'));
        $this->assertSame(1, TransactionCollectionMode::bagCountFromLabel('ถุงติดเชื้อ'));
        $this->assertSame(1, TransactionCollectionMode::bagCountFromLabel('ขยะโยน'));
        $this->assertSame(1, TransactionCollectionMode::bagCountFromLabel('ถุงติดเชื้อ x1'));
        $this->assertSame(1, TransactionCollectionMode::bagCountFromLabel(TransactionCollectionMode::BAG_VIRTUAL_QRCODE));
        $this->assertSame(0, TransactionCollectionMode::bagCountFromLabel('01-1234567'));
        $this->assertTrue(TransactionCollectionMode::isBagDetailQrcode('ขยะโยน'));
        $this->assertSame('000', TransactionCollectionMode::BAG_CODE_DISPLAY);
    }
}
