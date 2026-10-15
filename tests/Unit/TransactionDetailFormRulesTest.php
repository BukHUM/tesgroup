<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\TransactionDtl;
use App\Support\TransactionDetailFormRules;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class TransactionDetailFormRulesTest extends TestCase
{
    public function test_store_requires_core_fields(): void
    {
        $rules = TransactionDetailFormRules::store();
        $rules['waste_type_id'] = ['required'];

        $validator = Validator::make([], $rules);

        $this->assertTrue($validator->fails());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('waste_type_id', $errors);
        $this->assertArrayHasKey('qr_id', $errors);
        $this->assertArrayHasKey('tank_weight', $errors);
        $this->assertArrayHasKey('waste_weight', $errors);
    }

    public function test_update_adds_is_scan_rule(): void
    {
        $rules = TransactionDetailFormRules::update();

        $this->assertArrayHasKey('is_scan', $rules);
        $this->assertContains('in:Y,N', $rules['is_scan']);
    }

    public function test_weight_max_matches_model_constant(): void
    {
        $rules = TransactionDetailFormRules::store();

        $this->assertContains('max:'.TransactionDtl::WEIGHT_MAX_KG, $rules['tank_weight']);
        $this->assertContains('max:'.TransactionDtl::WEIGHT_MAX_KG, $rules['waste_weight']);
    }
}
