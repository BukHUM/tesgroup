<?php

namespace App\Services\Factory;

use App\Support\SchemaCache;

use Illuminate\Support\Facades\DB;

/**
 * ล้างข้อมูล workflow รถปฏิบัติงาน / factory visit สำหรับทดสอบ seeder ใหม่
 */
class FactoryVisitWorkflowCleaner
{
    public const DEMO_REF_PREFIX = 'FV-DEMO-';

    public const DEMO_SEED_NOTE = 'seed:FactoryVisitDemoSeeder';

    /**
     * @return array{
     *   scope: string,
     *   date: string|null,
     *   transactions: int,
     *   transaction_details: int,
     *   transaction_workers: int,
     *   factory_visits: int,
     *   factory_visit_transactions: int,
     *   checkins: int
     * }
     */
    public function preview(?string $date, string $scope = 'demo'): array
    {
        return $this->countsForScope($date, $scope);
    }

    /**
     * @return array{
     *   scope: string,
     *   date: string|null,
     *   transactions: int,
     *   transaction_details: int,
     *   transaction_workers: int,
     *   factory_visits: int,
     *   factory_visit_transactions: int,
     *   checkins: int
     * }
     */
    public function clear(?string $date, string $scope = 'demo'): array
    {
        $counts = $this->countsForScope($date, $scope);

        if ($counts['transactions'] === 0
            && $counts['factory_visits'] === 0
            && $counts['checkins'] === 0) {
            return $counts;
        }

        DB::transaction(function () use ($date, $scope, &$counts) {
            $txIds = $this->resolveTransactionIds($date, $scope);
            $visitIds = $this->resolveVisitIds($date, $scope, $txIds);

            if (SchemaCache::hasTable('tb_factory_visit_transaction')) {
                $pivotQuery = DB::table('tb_factory_visit_transaction');
                if ($visitIds !== []) {
                    $pivotQuery->where(function ($q) use ($visitIds, $txIds) {
                        $q->whereIn('factory_visit_id', $visitIds);
                        if ($txIds !== []) {
                            $q->orWhereIn('transaction_id', $txIds);
                        }
                    });
                } elseif ($txIds !== []) {
                    $pivotQuery->whereIn('transaction_id', $txIds);
                } else {
                    $pivotQuery->whereRaw('1 = 0');
                }
                $pivotQuery->delete();
            }

            if (SchemaCache::hasTable('tb_factory_visit') && $visitIds !== []) {
                DB::table('tb_factory_visit')->whereIn('id', $visitIds)->delete();
            }

            if ($txIds !== []) {
                DB::table('tb_transaction_dtl')->whereIn('transaction_id', $txIds)->delete();
                if (SchemaCache::hasTable('tb_transaction_worker')) {
                    DB::table('tb_transaction_worker')->whereIn('transaction_id', $txIds)->delete();
                }
                DB::table('tb_transaction')->whereIn('id', $txIds)->delete();
            }

            $checkinQuery = $this->checkinDeleteQuery($date, $scope);
            if ($checkinQuery !== null) {
                $checkinQuery->delete();
            }
        });

        return $counts;
    }

    /**
     * @return array{
     *   scope: string,
     *   date: string|null,
     *   transactions: int,
     *   transaction_details: int,
     *   transaction_workers: int,
     *   factory_visits: int,
     *   factory_visit_transactions: int,
     *   checkins: int
     * }
     */
    protected function countsForScope(?string $date, string $scope): array
    {
        $txIds = $this->resolveTransactionIds($date, $scope);
        $visitIds = $this->resolveVisitIds($date, $scope, $txIds);

        $fvtCount = 0;
        if (SchemaCache::hasTable('tb_factory_visit_transaction')) {
            $fvtQuery = DB::table('tb_factory_visit_transaction');
            if ($visitIds !== []) {
                $fvtQuery->where(function ($q) use ($visitIds, $txIds) {
                    $q->whereIn('factory_visit_id', $visitIds);
                    if ($txIds !== []) {
                        $q->orWhereIn('transaction_id', $txIds);
                    }
                });
            } elseif ($txIds !== []) {
                $fvtQuery->whereIn('transaction_id', $txIds);
            } else {
                $fvtQuery->whereRaw('1 = 0');
            }
            $fvtCount = (int) $fvtQuery->count();
        }

        $checkinCount = 0;
        $checkinQuery = $this->checkinDeleteQuery($date, $scope);
        if ($checkinQuery !== null) {
            $checkinCount = (int) (clone $checkinQuery)->count();
        }

        return [
            'scope' => $scope,
            'date' => $date,
            'transactions' => count($txIds),
            'transaction_details' => $txIds === [] ? 0 : (int) DB::table('tb_transaction_dtl')->whereIn('transaction_id', $txIds)->count(),
            'transaction_workers' => $txIds === [] || ! SchemaCache::hasTable('tb_transaction_worker')
                ? 0
                : (int) DB::table('tb_transaction_worker')->whereIn('transaction_id', $txIds)->count(),
            'factory_visits' => count($visitIds),
            'factory_visit_transactions' => $fvtCount,
            'checkins' => $checkinCount,
        ];
    }

    /**
     * @return list<int>
     */
    protected function resolveTransactionIds(?string $date, string $scope): array
    {
        $query = DB::table('tb_transaction')->where('inactive', 0);

        if ($scope === 'date') {
            if ($date === null || $date === '') {
                throw new \InvalidArgumentException('scope=date requires --date');
            }
            $query->whereDate('doc_date', $date);
        } else {
            $query->where(function ($q) {
                $q->where('ref_no', 'like', self::DEMO_REF_PREFIX.'%')
                    ->orWhere('note', self::DEMO_SEED_NOTE);
            });
            if ($date !== null && $date !== '') {
                $query->whereDate('doc_date', $date);
            }
        }

        return $query->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * @param  list<int>  $txIds
     * @return list<int>
     */
    protected function resolveVisitIds(?string $date, string $scope, array $txIds): array
    {
        $visitIds = [];

        if (SchemaCache::hasTable('tb_factory_visit')) {
            if ($scope === 'date' && $date !== null && $date !== '') {
                $visitIds = DB::table('tb_factory_visit')
                    ->where('inactive', 0)
                    ->whereDate('visit_date', $date)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            } elseif ($txIds !== [] && SchemaCache::hasTable('tb_factory_visit_transaction')) {
                $visitIds = DB::table('tb_factory_visit_transaction')
                    ->whereIn('transaction_id', $txIds)
                    ->pluck('factory_visit_id')
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->values()
                    ->all();
            }

            if ($scope === 'demo' && $date !== null && $date !== '' && $visitIds === []) {
                $visitIds = DB::table('tb_factory_visit')
                    ->where('inactive', 0)
                    ->whereDate('visit_date', $date)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }
        }

        return array_values(array_unique($visitIds));
    }

    /**
     * @return \Illuminate\Database\Query\Builder|null
     */
    protected function checkinDeleteQuery(?string $date, string $scope)
    {
        if (! SchemaCache::hasTable('tb_checkin')) {
            return null;
        }

        $timeCol = SchemaCache::hasColumn('tb_checkin', 'checkin_datetime') ? 'checkin_datetime' : 'checkin_time';
        $query = DB::table('tb_checkin')->where('inactive', 0);

        if ($scope === 'date') {
            if ($date === null || $date === '') {
                throw new \InvalidArgumentException('scope=date requires --date');
            }
            $query->whereDate($timeCol, $date)
                ->where('checkin_type', 'car');
        } else {
            $query->where(function ($q) {
                $q->where('note', self::DEMO_SEED_NOTE)
                    ->orWhere('location', self::DEMO_SEED_NOTE);
            });
            if ($date !== null && $date !== '') {
                $query->whereDate($timeCol, $date);
            }
        }

        return $query;
    }
}
