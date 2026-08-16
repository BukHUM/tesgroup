<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Shared factory-visit weighing flags for list/status enrichment.
 */
final class FactoryVisitWeighing
{
    /**
     * Transaction IDs linked to a visit that has finished full-truck weighing
     * (tare recorded or visit already in tare / pending approval / approved / closed).
     *
     * @param  list<int>  $transactionIds
     * @return array<int, true> keyed by transaction id
     */
    public static function completeTransactionIdSet(array $transactionIds): array
    {
        $transactionIds = array_values(array_unique(array_filter(array_map(
            static fn ($id) => (int) $id,
            $transactionIds
        ))));

        if ($transactionIds === []) {
            return [];
        }

        if (
            ! SchemaCache::hasTable('tb_factory_visit')
            || ! SchemaCache::hasTable('tb_factory_visit_transaction')
        ) {
            return [];
        }

        return DB::table('tb_factory_visit_transaction as fvt')
            ->join('tb_factory_visit as fv', 'fv.id', '=', 'fvt.factory_visit_id')
            ->whereIn('fvt.transaction_id', $transactionIds)
            ->where('fv.inactive', 0)
            ->where(function ($query): void {
                $query->whereNotNull('fv.tare_weight_kg')
                    ->orWhereIn('fv.status', [
                        FactoryVisitStatus::TARE_WEIGHED,
                        FactoryVisitStatus::PENDING_APPROVAL,
                        FactoryVisitStatus::APPROVED,
                        FactoryVisitStatus::CLOSED,
                    ]);
            })
            ->pluck('fvt.transaction_id')
            ->map(static fn ($id) => (int) $id)
            ->flip()
            ->all();
    }
}
