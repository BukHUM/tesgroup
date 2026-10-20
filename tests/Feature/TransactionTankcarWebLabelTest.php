<?php

namespace Tests\Feature;

use App\Support\FormFieldTokens;
use App\Support\TransactionFormValues;
use Tests\TestCase;

class TransactionTankcarWebLabelTest extends TestCase
{
    public function test_create_personnel_partial_uses_khaya_yon_label(): void
    {
        $this->withViewErrors([]);

        extract(FormFieldTokens::vars(), EXTR_SKIP);
        $txv = TransactionFormValues::resolver(null);

        $html = view('transactions.partials.create-section-personnel', compact(
            'fc', 'fl', 'flSm', 'fh', 'fe', 'fg', 'flSlot', 'flInSlot', 'txv'
        ) + [
            'parentZoneRoutes' => collect(),
            'wasteTypes' => collect(),
            'formRouteId' => null,
            'defaultWasteTypeId' => '',
        ])->render();

        $this->assertStringContainsString('1. ขยะโยน', $html);
        $this->assertStringContainsString('2. ต้องนำถังขึ้นรถ', $html);
        $this->assertStringContainsString('3. นำถังขึ้นรถ-บางถัง', $html);
        // ยังไม่เลือกโรงพยาบาล ค่าเริ่มต้นต้องเป็นขยะโยน (N)
        $this->assertMatchesRegularExpression('/<option value="N"\s+selected>1\. ขยะโยน<\/option>/', $html);
        $this->assertStringContainsString('พนักงานขับรถ (501)', $html);
        $this->assertStringContainsString('พนักงานเก็บขน (101)', $html);
        $this->assertStringNotContainsString('เก็บถุงติดเชื้อ', $html);
    }

    public function test_qty_partial_is_hidden_input_only(): void
    {
        extract(FormFieldTokens::vars(), EXTR_SKIP);
        $txv = TransactionFormValues::resolver(null);

        $html = view('transactions.partials.create-section-qty', compact('fc', 'fe', 'txv'))->render();

        $this->assertStringContainsString('type="hidden"', $html);
        $this->assertStringContainsString('id="qty"', $html);
        $this->assertStringNotContainsString('จำนวนถุง (เมื่อเก็บถุงติดเชื้อ)', $html);
        $this->assertStringNotContainsString('type="number"', $html);
    }
}
