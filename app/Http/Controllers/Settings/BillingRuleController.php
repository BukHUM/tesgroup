<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\BillingCondition;
use App\Models\BillingRule;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Support\HospitalBillingRateType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BillingRuleController extends Controller
{
    public function index(): View
    {
        $rules = BillingRule::query()
            ->with(['hospital', 'routeParentZone', 'activeConditions'])
            ->orderBy('scope')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('settings.billing-rules.index', [
            'rules' => $rules,
            'scopeOptions' => BillingRule::scopeOptions(),
            'rateTypeOptions' => HospitalBillingRateType::options(),
        ]);
    }

    public function create(): View
    {
        return view('settings.billing-rules.form', [
            'rule' => new BillingRule(['scope' => BillingRule::SCOPE_GLOBAL, 'sort_order' => 100, 'inactive' => 0]),
            'conditions' => collect(),
            'scopeOptions' => BillingRule::scopeOptions(),
            'rateTypeOptions' => HospitalBillingRateType::options(),
            'conditionTypeOptions' => BillingCondition::typeOptions(),
            'hospitals' => Hospital::query()->active()->orderBy('hospital_name')->limit(500)->get(['id', 'hospital_name']),
            'routes' => ParentZone::query()->routes()->where('inactive', 0)->orderBy('parent_zone_name')->get(['id', 'parent_zone_name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRule($request);
        $rule = BillingRule::create($data);
        $this->syncConditions($rule, $request);

        return redirect()
            ->route('hospitals.billing-rules.index')
            ->with('success', 'เพิ่มกฎคิดเงินเรียบร้อยแล้ว');
    }

    public function edit(BillingRule $billingRule): View
    {
        $billingRule->load('conditions');

        return view('settings.billing-rules.form', [
            'rule' => $billingRule,
            'conditions' => $billingRule->conditions,
            'scopeOptions' => BillingRule::scopeOptions(),
            'rateTypeOptions' => HospitalBillingRateType::options(),
            'conditionTypeOptions' => BillingCondition::typeOptions(),
            'hospitals' => Hospital::query()->active()->orderBy('hospital_name')->limit(500)->get(['id', 'hospital_name']),
            'routes' => ParentZone::query()->routes()->where('inactive', 0)->orderBy('parent_zone_name')->get(['id', 'parent_zone_name']),
        ]);
    }

    public function update(Request $request, BillingRule $billingRule): RedirectResponse
    {
        $data = $this->validateRule($request);
        $billingRule->update($data);
        $this->syncConditions($billingRule, $request);

        return redirect()
            ->route('hospitals.billing-rules.index')
            ->with('success', 'บันทึกกฎคิดเงินเรียบร้อยแล้ว');
    }

    public function destroy(BillingRule $billingRule): RedirectResponse
    {
        $billingRule->conditions()->delete();
        $billingRule->delete();

        return redirect()
            ->route('hospitals.billing-rules.index')
            ->with('success', 'ลบกฎคิดเงินแล้ว');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRule(Request $request): array
    {
        $scope = (string) $request->input('scope', BillingRule::SCOPE_GLOBAL);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'scope' => ['required', Rule::in(array_keys(BillingRule::scopeOptions()))],
            'hospital_id' => ['nullable', 'integer', 'exists:tb_hospital,id'],
            'route_parent_zone_id' => ['nullable', 'integer', 'exists:tb_parent_zone,id'],
            'contract_id' => ['nullable', 'integer'],
            'rate_type' => ['nullable', Rule::in(array_keys(HospitalBillingRateType::options()))],
            'rate_amount' => ['nullable', 'numeric', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'inactive' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        return [
            'name' => $validated['name'],
            'scope' => $scope,
            'hospital_id' => $scope === BillingRule::SCOPE_HOSPITAL ? ($validated['hospital_id'] ?? null) : null,
            'route_parent_zone_id' => $scope === BillingRule::SCOPE_ROUTE ? ($validated['route_parent_zone_id'] ?? null) : null,
            'contract_id' => $scope === BillingRule::SCOPE_CONTRACT ? ($validated['contract_id'] ?? null) : null,
            'rate_type' => $validated['rate_type'] ?? null,
            'rate_amount' => $request->filled('rate_amount') ? $validated['rate_amount'] : null,
            'sort_order' => (int) ($validated['sort_order'] ?? 100),
            'inactive' => $request->boolean('inactive') ? 1 : 0,
            'note' => $validated['note'] ?? null,
        ];
    }

    private function syncConditions(BillingRule $rule, Request $request): void
    {
        $rows = $request->input('conditions', []);
        if (! is_array($rows)) {
            return;
        }

        $keepIds = [];
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $type = $row['condition_type'] ?? '';
            if ($type === '') {
                continue;
            }

            $payload = [
                'condition_type' => $type,
                'params' => $this->conditionParamsFromRow($type, $row),
                'deduction_amount' => filled($row['deduction_amount'] ?? null) ? $row['deduction_amount'] : null,
                'deduction_percent' => filled($row['deduction_percent'] ?? null) ? $row['deduction_percent'] : null,
                'sort_order' => (int) ($row['sort_order'] ?? (($index + 1) * 10)),
                'inactive' => ! empty($row['inactive']) ? 1 : 0,
            ];

            if (! empty($row['id'])) {
                $condition = BillingCondition::query()
                    ->where('billing_rule_id', $rule->id)
                    ->where('id', $row['id'])
                    ->first();
                if ($condition) {
                    $condition->update($payload);
                    $keepIds[] = $condition->id;

                    continue;
                }
            }

            $created = $rule->conditions()->create($payload);
            $keepIds[] = $created->id;
        }

        $rule->conditions()->whereNotIn('id', $keepIds)->delete();
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null
     */
    private function conditionParamsFromRow(string $type, array $row): ?array
    {
        return match ($type) {
            BillingCondition::LOW_CSAT => ['max_score' => (int) ($row['max_score'] ?? 2)],
            BillingCondition::REQUIRE_MIN_QTY => ['min_kg' => (float) ($row['min_kg'] ?? 0)],
            BillingCondition::LATE_COLLECTION => ['grace_hours' => (int) ($row['grace_hours'] ?? 0)],
            default => null,
        };
    }
}
