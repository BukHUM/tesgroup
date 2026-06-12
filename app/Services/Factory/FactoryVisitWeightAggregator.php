<?php

namespace App\Services\Factory;

use App\Models\FactoryVisit;
use Illuminate\Support\Facades\DB;

class FactoryVisitWeightAggregator
{
    /**
     * @return array{sum_tank_weight_kg: float, sum_waste_weight_kg: float}
     */
    public function sumsForVisit(FactoryVisit $visit): array
    {
        $transactionIds = $visit->visitTransactions()
            ->pluck('transaction_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($transactionIds === []) {
            return ['sum_tank_weight_kg' => 0.0, 'sum_waste_weight_kg' => 0.0];
        }

        $row = DB::table('tb_transaction_dtl')
            ->whereIn('transaction_id', $transactionIds)
            ->where('inactive', 0)
            ->whereNull('delete_at')
            ->selectRaw('COALESCE(SUM(tank_weight), 0) as sum_tank, COALESCE(SUM(waste_weight), 0) as sum_waste')
            ->first();

        return [
            'sum_tank_weight_kg' => round((float) ($row->sum_tank ?? 0), 2),
            'sum_waste_weight_kg' => round((float) ($row->sum_waste ?? 0), 2),
        ];
    }

    public function refreshVisitTotals(FactoryVisit $visit): FactoryVisit
    {
        $sums = $this->sumsForVisit($visit);
        $visit->sum_tank_weight_kg = $sums['sum_tank_weight_kg'];
        $visit->sum_waste_weight_kg = $sums['sum_waste_weight_kg'];

        $weights = \App\Support\FactoryVisitStatus::computeWeights(
            $visit->gross_weight_kg !== null ? (float) $visit->gross_weight_kg : null,
            $visit->tare_weight_kg !== null ? (float) $visit->tare_weight_kg : null,
            $sums['sum_waste_weight_kg'],
        );

        $visit->net_weight_kg = $weights['net'];
        $visit->weight_delta_kg = $weights['delta'];

        return $visit;
    }
}
