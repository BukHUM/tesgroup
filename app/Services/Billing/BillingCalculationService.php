<?php

namespace App\Services\Billing;

use App\Models\BillingCondition;
use App\Models\BillingRule;
use App\Models\CollectionSatisfaction;
use App\Models\Hospital;
use App\Models\Transaction;
use App\Support\HospitalBillingRateType;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BillingCalculationService
{
    public function __construct(
        private readonly BillingRuleMatcher $matcher,
    ) {}

    /**
     * @return array{
     *     base: float,
     *     deductions: list<array{type: string, label: string, amount: float}>,
     *     deduction_total: float,
     *     net: float,
     *     billable: bool,
     *     rule_id: int|null,
     *     rule_name: string|null,
     *     rate_type: string|null,
     *     rate_amount: float|null,
     *     source: string
     * }
     */
    public function forTransaction(Transaction $transaction, ?Collection $rules = null, ?Collection $satisfactions = null): array
    {
        $transaction->loadMissing(['hospital', 'collectionSatisfaction']);
        $hospital = $transaction->hospital;
        if ($hospital === null) {
            return $this->emptyResult('ไม่มีโรงพยาบาล');
        }

        $rules ??= $this->activeRules();
        $rule = $this->matcher->matchForTransaction($transaction, $rules);
        $resolved = $this->resolveRate($rule, $hospital);

        if ($resolved['rate_type'] === null || $resolved['rate_amount'] === null) {
            return $this->emptyResult('ยังไม่กำหนดอัตรา', $rule, $resolved);
        }

        if ($resolved['rate_type'] === HospitalBillingRateType::MONTHLY_FLAT) {
            return $this->emptyResult('เหมาจ่ายรายเดือน — คำนวณระดับช่วงเวลา', $rule, $resolved);
        }

        if ($transaction->completed_at === null) {
            return $this->emptyResult('งานยังไม่เสร็จ', $rule, $resolved);
        }

        $satisfaction = $satisfactions !== null
            ? $satisfactions->get($transaction->id)
            : $transaction->collectionSatisfaction;

        $conditions = $rule?->relationLoaded('activeConditions')
            ? $rule->activeConditions
            : ($rule?->activeConditions()->get() ?? collect());

        if ($this->hasBlockingCondition($conditions, $transaction, $satisfaction)) {
            return $this->emptyResult('ไม่ผ่านเงื่อนไขขั้นต่ำ', $rule, $resolved);
        }

        $base = $this->calculateBase($resolved['rate_type'], $resolved['rate_amount'], $transaction);
        $deductions = $this->applyDeductions($conditions, $transaction, $satisfaction, $base);
        $deductionTotal = array_sum(array_column($deductions, 'amount'));

        return [
            'base' => round($base, 2),
            'deductions' => $deductions,
            'deduction_total' => round($deductionTotal, 2),
            'net' => round(max(0, $base - $deductionTotal), 2),
            'billable' => $base > 0,
            'rule_id' => $rule?->id,
            'rule_name' => $rule?->name,
            'rate_type' => $resolved['rate_type'],
            'rate_amount' => $resolved['rate_amount'],
            'source' => $resolved['source'],
        ];
    }

    /**
     * @return array{
     *     gross: float,
     *     deductions: float,
     *     low_csat_deductions: float,
     *     net: float,
     *     billable_transactions: int,
     *     skipped_transactions: int,
     *     monthly_flat_total: float,
     *     monthly_flat_hospitals: int
     * }
     */
    public function summarizePeriod(string $start, string $end, ?array $routeIds = null): array
    {
        $rules = $this->activeRules();
        $table = TransactionTables::allTransactions();

        $query = DB::table($table.' as t')
            ->join('tb_hospital as h', 'h.id', '=', 't.hospital_id')
            ->where('t.inactive', 0)
            ->whereNotNull('t.completed_at')
            ->whereBetween('t.doc_date', [$start, $end]);

        if ($routeIds !== null && $routeIds !== []) {
            $query->whereIn('t.route_parent_zone_id', $routeIds);
        }

        $rows = $query
            ->select([
                't.id', 't.hospital_id', 't.contract_id', 't.route_parent_zone_id',
                't.qty', 't.completed_at', 't.doc_date',
                'h.payment_type1', 'h.billing_rate_amount', 'h.billing_monthly_cap_kg',
            ])
            ->orderBy('t.id')
            ->get();

        $txIds = $rows->pluck('id')->all();
        $satisfactions = CollectionSatisfaction::query()
            ->whereIn('transaction_id', $txIds)
            ->get()
            ->keyBy('transaction_id');

        $gross = 0.0;
        $deductions = 0.0;
        $lowCsatDeductions = 0.0;
        $billable = 0;
        $skipped = 0;
        $monthlyHospitalMonths = [];

        foreach ($rows as $row) {
            $tx = $this->transactionFromRow($row);
            $hospital = $this->hospitalFromRow($row);
            $tx->setRelation('hospital', $hospital);

            $rule = $this->matcher->matchForTransaction($tx, $rules);
            $resolved = $this->resolveRate($rule, $hospital);

            if ($resolved['rate_type'] === HospitalBillingRateType::MONTHLY_FLAT) {
                $skipped++;
                if ($resolved['rate_amount'] !== null) {
                    $monthKey = $row->hospital_id.'|'.Carbon::parse($row->doc_date)->format('Y-m');
                    $monthlyHospitalMonths[$monthKey] = [
                        'hospital_id' => (int) $row->hospital_id,
                        'month' => Carbon::parse($row->doc_date)->startOfMonth(),
                        'rate' => $resolved['rate_amount'],
                    ];
                }

                continue;
            }

            if ($resolved['rate_type'] === null || $resolved['rate_amount'] === null) {
                $skipped++;

                continue;
            }

            $result = $this->forTransaction($tx, $rules, $satisfactions);
            if (! $result['billable']) {
                $skipped++;

                continue;
            }

            $billable++;
            $gross += $result['base'];
            $deductions += $result['deduction_total'];

            foreach ($result['deductions'] as $d) {
                if ($d['type'] === BillingCondition::LOW_CSAT) {
                    $lowCsatDeductions += $d['amount'];
                }
            }
        }

        $monthlyFlatTotal = $this->sumMonthlyFlatProrated($monthlyHospitalMonths, $start, $end);
        $gross += $monthlyFlatTotal;
        $net = max(0, $gross - $deductions);

        return [
            'gross' => round($gross, 2),
            'deductions' => round($deductions, 2),
            'low_csat_deductions' => round($lowCsatDeductions, 2),
            'net' => round($net, 2),
            'billable_transactions' => $billable,
            'skipped_transactions' => $skipped,
            'monthly_flat_total' => round($monthlyFlatTotal, 2),
            'monthly_flat_hospitals' => count($monthlyHospitalMonths),
        ];
    }

    /**
     * @return Collection<int, BillingRule>
     */
    public function activeRules(): Collection
    {
        return BillingRule::query()
            ->active()
            ->with(['activeConditions'])
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @return array{rate_type: string|null, rate_amount: float|null, source: string}
     */
    private function resolveRate(?BillingRule $rule, Hospital $hospital): array
    {
        $rateType = $rule?->rate_type ?: $hospital->billingRateTypeKey();
        $rateAmount = $rule?->rate_amount !== null
            ? (float) $rule->rate_amount
            : ($hospital->billing_rate_amount !== null ? (float) $hospital->billing_rate_amount : null);

        $source = match (true) {
            $rule?->rate_type !== null || $rule?->rate_amount !== null => 'rule',
            $rateType !== null => 'hospital',
            default => 'none',
        };

        return [
            'rate_type' => $rateType,
            'rate_amount' => $rateAmount,
            'source' => $source,
        ];
    }

    private function calculateBase(string $rateType, float $rateAmount, Transaction $transaction): float
    {
        return match ($rateType) {
            HospitalBillingRateType::PER_KG => max(0, (float) ($transaction->qty ?? 0)) * $rateAmount,
            HospitalBillingRateType::PER_TRIP => $rateAmount,
            default => 0.0,
        };
    }

    /**
     * @param  Collection<int, BillingCondition>  $conditions
     */
    private function hasBlockingCondition(
        Collection $conditions,
        Transaction $transaction,
        ?CollectionSatisfaction $satisfaction,
    ): bool {
        foreach ($conditions as $condition) {
            if ($condition->condition_type === BillingCondition::REQUIRE_COMPLETED && $transaction->completed_at === null) {
                return true;
            }

            if ($condition->condition_type === BillingCondition::REQUIRE_MIN_QTY) {
                $minKg = (float) ($condition->params['min_kg'] ?? 0);
                if ($minKg > 0 && (float) ($transaction->qty ?? 0) < $minKg) {
                    return true;
                }
            }

        }

        return false;
    }

    /**
     * @param  Collection<int, BillingCondition>  $conditions
     * @return list<array{type: string, label: string, amount: float}>
     */
    private function applyDeductions(
        Collection $conditions,
        Transaction $transaction,
        ?CollectionSatisfaction $satisfaction,
        float $base,
    ): array {
        $deductions = [];

        foreach ($conditions->sortBy('sort_order') as $condition) {
            if (! $this->deductionTriggers($condition, $transaction, $satisfaction)) {
                continue;
            }

            $amount = $this->deductionAmount($condition, $base);
            if ($amount <= 0) {
                continue;
            }

            $deductions[] = [
                'type' => $condition->condition_type,
                'label' => $condition->typeLabel(),
                'amount' => round($amount, 2),
            ];
        }

        return $deductions;
    }

    private function deductionTriggers(
        BillingCondition $condition,
        Transaction $transaction,
        ?CollectionSatisfaction $satisfaction,
    ): bool {
        return match ($condition->condition_type) {
            BillingCondition::LOW_CSAT => $satisfaction !== null
                && $satisfaction->score <= (int) ($condition->params['max_score'] ?? 2),
            BillingCondition::LATE_COLLECTION,
            BillingCondition::OFF_SCHEDULE,
            BillingCondition::NO_UNIFORM,
            BillingCondition::NO_COORDINATION => false,
            default => false,
        };
    }

    private function deductionAmount(BillingCondition $condition, float $base): float
    {
        if ($condition->deduction_amount !== null && (float) $condition->deduction_amount > 0) {
            return (float) $condition->deduction_amount;
        }

        if ($condition->deduction_percent !== null && (float) $condition->deduction_percent > 0) {
            return $base * ((float) $condition->deduction_percent / 100);
        }

        return 0.0;
    }

    /**
     * @param  array<string, array{hospital_id: int, month: Carbon, rate: float}>  $entries
     */
    private function sumMonthlyFlatProrated(array $entries, string $start, string $end): float
    {
        $periodStart = Carbon::parse($start)->startOfDay();
        $periodEnd = Carbon::parse($end)->endOfDay();
        $total = 0.0;

        foreach ($entries as $entry) {
            $monthStart = $entry['month']->copy()->startOfMonth();
            $monthEnd = $entry['month']->copy()->endOfMonth();
            $overlapStart = $monthStart->greaterThan($periodStart) ? $monthStart : $periodStart;
            $overlapEnd = $monthEnd->lessThan($periodEnd) ? $monthEnd : $periodEnd;

            if ($overlapStart->greaterThan($overlapEnd)) {
                continue;
            }

            $daysInMonth = (int) $monthStart->daysInMonth;
            $overlapDays = $overlapStart->diffInDays($overlapEnd) + 1;
            $total += $entry['rate'] * ($overlapDays / $daysInMonth);
        }

        return $total;
    }

    /**
     * @param  array{rate_type: string|null, rate_amount: float|null, source: string}  $resolved
     * @return array{
     *     base: float,
     *     deductions: list<array{type: string, label: string, amount: float}>,
     *     deduction_total: float,
     *     net: float,
     *     billable: bool,
     *     rule_id: int|null,
     *     rule_name: string|null,
     *     rate_type: string|null,
     *     rate_amount: float|null,
     *     source: string
     * }
     */
    private function emptyResult(string $reason, ?BillingRule $rule = null, array $resolved = []): array
    {
        return [
            'base' => 0.0,
            'deductions' => [],
            'deduction_total' => 0.0,
            'net' => 0.0,
            'billable' => false,
            'rule_id' => $rule?->id,
            'rule_name' => $rule?->name,
            'rate_type' => $resolved['rate_type'] ?? null,
            'rate_amount' => $resolved['rate_amount'] ?? null,
            'source' => $resolved['source'] ?? $reason,
        ];
    }

    private function transactionFromRow(object $row): Transaction
    {
        $tx = new Transaction;
        $tx->id = (int) $row->id;
        $tx->hospital_id = (int) $row->hospital_id;
        $tx->contract_id = $row->contract_id !== null ? (int) $row->contract_id : null;
        $tx->route_parent_zone_id = $row->route_parent_zone_id !== null ? (int) $row->route_parent_zone_id : null;
        $tx->qty = $row->qty !== null ? (int) $row->qty : 0;
        $tx->completed_at = $row->completed_at ? Carbon::parse($row->completed_at) : null;
        $tx->doc_date = Carbon::parse($row->doc_date);

        return $tx;
    }

    private function hospitalFromRow(object $row): Hospital
    {
        $hospital = new Hospital;
        $hospital->id = (int) $row->hospital_id;
        $hospital->payment_type1 = $row->payment_type1;
        $hospital->billing_rate_amount = $row->billing_rate_amount;
        $hospital->billing_monthly_cap_kg = $row->billing_monthly_cap_kg;

        return $hospital;
    }
}
