<?php

namespace App\Services\Billing;

use App\Models\BillingRule;
use App\Models\Transaction;
use Illuminate\Support\Collection;

class BillingRuleMatcher
{
    /** @var array<string, int> */
    private const SCOPE_PRIORITY = [
        BillingRule::SCOPE_CONTRACT => 1,
        BillingRule::SCOPE_HOSPITAL => 2,
        BillingRule::SCOPE_ROUTE => 3,
        BillingRule::SCOPE_GLOBAL => 4,
    ];

    /**
     * @param  Collection<int, BillingRule>  $rules
     */
    public function matchForTransaction(Transaction $transaction, Collection $rules): ?BillingRule
    {
        $transaction->loadMissing('hospital');

        $applicable = $rules->filter(fn (BillingRule $rule) => $this->ruleApplies($rule, $transaction));

        if ($applicable->isEmpty()) {
            return null;
        }

        return $applicable
            ->sortBy([
                fn (BillingRule $rule) => self::SCOPE_PRIORITY[$rule->scope] ?? 99,
                'sort_order',
                'id',
            ])
            ->first();
    }

    private function ruleApplies(BillingRule $rule, Transaction $transaction): bool
    {
        return match ($rule->scope) {
            BillingRule::SCOPE_CONTRACT => $transaction->contract_id !== null
                && (int) $transaction->contract_id === (int) $rule->contract_id,
            BillingRule::SCOPE_HOSPITAL => (int) $transaction->hospital_id === (int) $rule->hospital_id,
            BillingRule::SCOPE_ROUTE => $transaction->route_parent_zone_id !== null
                && (int) $transaction->route_parent_zone_id === (int) $rule->route_parent_zone_id,
            BillingRule::SCOPE_GLOBAL => true,
            default => false,
        };
    }
}
