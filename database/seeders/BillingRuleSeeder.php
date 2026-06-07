<?php

namespace Database\Seeders;

use App\Models\BillingCondition;
use App\Models\BillingRule;
use Illuminate\Database\Seeder;

class BillingRuleSeeder extends Seeder
{
    public function run(): void
    {
        if (BillingRule::query()->exists()) {
            return;
        }

        $rule = BillingRule::create([
            'name' => 'ค่าเริ่มต้นระบบ',
            'scope' => BillingRule::SCOPE_GLOBAL,
            'rate_type' => null,
            'rate_amount' => null,
            'sort_order' => 100,
            'inactive' => 0,
            'note' => 'ใช้อัตราจากหน้ารายละเอียดโรงพยาบาล (payment_type1 + billing_rate_amount)',
        ]);

        BillingCondition::create([
            'billing_rule_id' => $rule->id,
            'condition_type' => BillingCondition::REQUIRE_COMPLETED,
            'params' => null,
            'sort_order' => 10,
            'inactive' => 0,
        ]);

        BillingCondition::create([
            'billing_rule_id' => $rule->id,
            'condition_type' => BillingCondition::LOW_CSAT,
            'params' => ['max_score' => 2],
            'deduction_amount' => 500,
            'sort_order' => 20,
            'inactive' => 0,
        ]);
    }
}
