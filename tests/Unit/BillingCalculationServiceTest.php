<?php

namespace Tests\Unit;

use App\Models\BillingCondition;
use App\Models\BillingRule;
use App\Models\CollectionSatisfaction;
use App\Models\Hospital;
use App\Models\Transaction;
use App\Services\Billing\BillingCalculationService;
use App\Services\Billing\BillingRuleMatcher;
use App\Support\HospitalBillingRateType;
use Carbon\Carbon;
use Tests\TestCase;

class BillingCalculationServiceTest extends TestCase
{
    private BillingCalculationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new BillingCalculationService(new BillingRuleMatcher);
    }

    public function test_per_kg_from_hospital_rate(): void
    {
        $hospital = new Hospital([
            'payment_type1' => 'ราคาต่อกิโลกรัม',
            'billing_rate_amount' => 10,
        ]);
        $hospital->id = 1;

        $tx = new Transaction([
            'hospital_id' => 1,
            'qty' => 50,
            'completed_at' => Carbon::now(),
        ]);
        $tx->id = 99;
        $tx->setRelation('hospital', $hospital);
        $tx->setRelation('collectionSatisfaction', null);

        $result = $this->service->forTransaction($tx, collect());

        $this->assertTrue($result['billable']);
        $this->assertSame(500.0, $result['base']);
        $this->assertSame(500.0, $result['net']);
        $this->assertSame(HospitalBillingRateType::PER_KG, $result['rate_type']);
    }

    public function test_low_csat_deduction_from_rule(): void
    {
        $rule = new BillingRule([
            'name' => 'ทดสอบ',
            'scope' => BillingRule::SCOPE_GLOBAL,
            'sort_order' => 1,
        ]);
        $rule->id = 1;

        $condition = new BillingCondition([
            'condition_type' => BillingCondition::LOW_CSAT,
            'params' => ['max_score' => 2],
            'deduction_amount' => 200,
            'sort_order' => 10,
            'inactive' => 0,
        ]);
        $rule->setRelation('activeConditions', collect([$condition]));

        $hospital = new Hospital([
            'payment_type1' => 'เหมาจ่ายล่วงหน้า',
            'billing_rate_amount' => 1000,
        ]);
        $hospital->id = 1;

        $tx = new Transaction([
            'hospital_id' => 1,
            'qty' => 0,
            'completed_at' => Carbon::now(),
        ]);
        $tx->id = 1;
        $tx->setRelation('hospital', $hospital);

        $csat = new CollectionSatisfaction(['score' => 2, 'transaction_id' => 1]);
        $tx->setRelation('collectionSatisfaction', $csat);

        $result = $this->service->forTransaction($tx, collect([$rule]), collect([1 => $csat]));

        $this->assertSame(1000.0, $result['base']);
        $this->assertSame(200.0, $result['deduction_total']);
        $this->assertSame(800.0, $result['net']);
    }
}
