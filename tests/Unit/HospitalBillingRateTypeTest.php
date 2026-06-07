<?php

namespace Tests\Unit;

use App\Support\HospitalBillingRateType;
use PHPUnit\Framework\TestCase;

class HospitalBillingRateTypeTest extends TestCase
{
    public function test_legacy_label_round_trip(): void
    {
        foreach (HospitalBillingRateType::options() as $key => $label) {
            $this->assertSame($key, HospitalBillingRateType::keyFromLegacyLabel($label));
            $this->assertSame($label, HospitalBillingRateType::legacyLabelFromKey($key));
        }
    }

    public function test_amount_unit_labels(): void
    {
        $this->assertSame('บาท/เที่ยว', HospitalBillingRateType::amountUnitLabel(HospitalBillingRateType::PER_TRIP));
        $this->assertSame('บาท/กก.', HospitalBillingRateType::amountUnitLabel(HospitalBillingRateType::PER_KG));
        $this->assertSame('บาท/เดือน', HospitalBillingRateType::amountUnitLabel(HospitalBillingRateType::MONTHLY_FLAT));
    }
}
