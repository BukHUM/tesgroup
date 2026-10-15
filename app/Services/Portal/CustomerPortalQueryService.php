<?php

namespace App\Services\Portal;

use App\Models\Hospital;
use App\Models\HospitalLineRecipient;
use App\Models\HospitalPortalAccess;
use App\Models\Transaction;
use App\Models\TransactionBacklogResolution;
use App\Models\TransactionCustomerConfirmation;
use App\Models\User;
use App\Models\WasteType;
use App\Support\HospitalCollectionSchedule;
use App\Support\LineUserDisplay;
use App\Support\OfflineTransactionSyncStatus;
use App\Support\PortalCustomerCompletion;
use App\Support\PortalListFilters;
use App\Support\PortalTransactionTab;
use App\Support\SchemaCache;
use App\Support\TransactionBacklogReason;
use App\Support\TransactionListStatus;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CustomerPortalQueryService
{
    public function hospital(int $hospitalId): ?Hospital
    {
        return Hospital::query()
            ->select([
                'id',
                'hospital_name',
                'hospital_code',
                'contract_start_date',
                'contract_end_date',
                'contract_document_path',
                'contract_document_original_name',
                'collection_schedule',
                'collection_schedule_note',
                'collection_schedule_strict',
                'inactive',
            ])
            ->find($hospitalId);
    }

    /**
     * @return array<string, mixed>
     */
    public function collectionScheduleDisplay(Hospital $hospital): array
    {
        $schedule = is_array($hospital->collection_schedule ?? null)
            ? $hospital->collection_schedule
            : null;

        return HospitalCollectionSchedule::forDisplay(
            $schedule,
            $hospital->collection_schedule_note ?? null,
        );
    }

    public function hasContractDocument(Hospital $hospital): bool
    {
        if (! config('portal.features.contract_download', true)) {
            return false;
        }

        $path = $hospital->contract_document_path;

        return is_string($path) && $path !== '';
    }

    /**
     * @return array{
     *   contract_start: ?string,
     *   contract_end: ?string,
     *   contract_status: string,
     *   contract_status_label: string,
     *   days_remaining: ?int
     * }
     */
    public function contractSummary(Hospital $hospital): array
    {
        $start = $hospital->contract_start_date;
        $end = $hospital->contract_end_date;
        $today = now()->startOfDay();

        $status = 'none';
        $label = 'ไม่ระบุวันสัญญา';
        $daysRemaining = null;

        if ($end) {
            $endDay = $end->copy()->startOfDay();
            $daysRemaining = (int) $today->diffInDays($endDay, false);
            $expiringDays = (int) config('portal.contract_expiring_days', 30);

            if ($daysRemaining < 0) {
                $status = 'expired';
                $label = 'สัญญาหมดอายุแล้ว';
            } elseif ($daysRemaining <= $expiringDays) {
                $status = 'expiring';
                $label = 'ใกล้หมดอายุ';
            } else {
                $status = 'active';
                $label = 'อยู่ในสัญญา';
            }
        } elseif ($start) {
            $status = 'active';
            $label = 'อยู่ในสัญญา';
        }

        return [
            'contract_start' => $start?->format('d/m/Y'),
            'contract_end' => $end?->format('d/m/Y'),
            'contract_status' => $status,
            'contract_status_label' => $label,
            'days_remaining' => $daysRemaining,
        ];
    }

    /**
     * @return array{
     *   upcoming_count: int,
     *   upcoming_preview: list<array{id: int, doc_date: string, ref_no: string, time_in: ?string}>,
     *   upcoming_more: int
     * }
     */
    public function upcomingSummary(int $hospitalId): array
    {
        $today = now()->startOfDay()->toDateString();
        $until = now()->startOfDay()->addMonths((int) config('portal.upcoming_months', 12))->toDateString();
        $previewLimit = (int) config('portal.upcoming_preview_limit', 8);

        $base = Transaction::query()
            ->where('hospital_id', $hospitalId)
            ->where('inactive', 0)
            ->tap(fn ($q) => PortalCustomerCompletion::applyOpenScope($q))
            ->whereBetween('doc_date', [$today, $until]);

        $upcomingCount = (clone $base)->count();

        $preview = (clone $base)
            ->orderBy('doc_date')
            ->orderBy('time_in')
            ->limit($previewLimit)
            ->get(['id', 'doc_date', 'ref_no', 'time_in'])
            ->map(fn (Transaction $t) => [
                'id' => $t->id,
                'doc_date' => $t->doc_date?->format('d/m/Y') ?? '',
                'ref_no' => $t->display_ref_no,
                'time_in' => $t->time_in ? substr((string) $t->time_in, 0, 5) : null,
            ])
            ->all();

        return [
            'upcoming_count' => $upcomingCount,
            'upcoming_preview' => $preview,
            'upcoming_more' => max(0, $upcomingCount - count($preview)),
        ];
    }

    /**
     * @return array{
     *   tomorrow_count: int,
     *   tomorrow_preview: list<array{id: int, doc_date: string, ref_no: string, time_in: ?string}>
     * }
     */
    public function tomorrowSummary(int $hospitalId): array
    {
        $tomorrow = now()->addDay()->startOfDay()->toDateString();

        $base = Transaction::query()
            ->where('hospital_id', $hospitalId)
            ->where('inactive', 0)
            ->tap(fn ($q) => PortalCustomerCompletion::applyOpenScope($q))
            ->whereDate('doc_date', $tomorrow);

        $count = (clone $base)->count();

        $preview = (clone $base)
            ->orderBy('time_in')
            ->limit(5)
            ->get(['id', 'doc_date', 'ref_no', 'time_in'])
            ->map(fn (Transaction $t) => [
                'id' => $t->id,
                'doc_date' => $t->doc_date?->format('d/m/Y') ?? '',
                'ref_no' => $t->display_ref_no,
                'time_in' => $t->time_in ? substr((string) $t->time_in, 0, 5) : null,
            ])
            ->all();

        return [
            'tomorrow_count' => $count,
            'tomorrow_preview' => $preview,
        ];
    }

    public function statusCounts(int $hospitalId): array
    {
        $ttl = (int) config('portal.cache_seconds', 45);
        if ($ttl > 0) {
            return Cache::remember(
                "portal:status_counts:{$hospitalId}",
                $ttl,
                fn () => $this->computeStatusCounts($hospitalId),
            );
        }

        return $this->computeStatusCounts($hospitalId);
    }

    /**
     * @return array{pending_today: int, in_progress: int, completed_month: int, overdue: int}
     */
    private function computeStatusCounts(int $hospitalId): array
    {
        $today = now()->startOfDay();
        $monthStart = $today->copy()->startOfMonth()->toDateString();
        $monthEnd = $today->copy()->endOfMonth()->toDateString();
        $todayStr = $today->toDateString();

        $row = Transaction::query()
            ->where('hospital_id', $hospitalId)
            ->where('inactive', 0)
            ->tap(fn ($q) => PortalCustomerCompletion::applyOpenScope($q))
            ->selectRaw(
                'SUM(CASE WHEN doc_date < ? THEN 1 ELSE 0 END) as overdue_count,
                SUM(CASE WHEN doc_date = ? AND departure_started_at IS NULL AND checked_in_at IS NULL AND hospital_checked_out_at IS NULL THEN 1 ELSE 0 END) as pending_today_count,
                SUM(CASE WHEN doc_date < ? THEN 0 WHEN doc_date = ? AND departure_started_at IS NULL AND checked_in_at IS NULL AND hospital_checked_out_at IS NULL THEN 0 WHEN departure_started_at IS NOT NULL OR checked_in_at IS NOT NULL OR hospital_checked_out_at IS NOT NULL THEN 1 ELSE 0 END) as in_progress_count',
                [$todayStr, $todayStr, $todayStr, $todayStr],
            )
            ->first();

        $completedMonth = Transaction::query()
            ->where('hospital_id', $hospitalId)
            ->where('inactive', 0)
            ->tap(fn ($q) => PortalCustomerCompletion::applyCompletedScope($q))
            ->whereBetween('doc_date', [$monthStart, $monthEnd])
            ->count();

        return [
            'pending_today' => (int) ($row->pending_today_count ?? 0),
            'in_progress' => (int) ($row->in_progress_count ?? 0),
            'completed_month' => $completedMonth,
            'overdue' => (int) ($row->overdue_count ?? 0),
        ];
    }

    public function tabCounts(int $hospitalId): array
    {
        $ttl = (int) config('portal.cache_seconds', 45);
        if ($ttl > 0) {
            return Cache::remember(
                "portal:tab_counts:{$hospitalId}",
                $ttl,
                fn () => $this->computeTabCounts($hospitalId),
            );
        }

        return $this->computeTabCounts($hospitalId);
    }

    /**
     * @return array<string, int>
     */
    private function computeTabCounts(int $hospitalId): array
    {
        $today = now()->startOfDay()->toDateString();
        $until = now()->startOfDay()->addMonths((int) config('portal.upcoming_months', 12))->toDateString();

        $open = '(customer_confirmed_at IS NULL OR hospital_checked_out_at IS NULL)';
        $completed = '(customer_confirmed_at IS NOT NULL AND hospital_checked_out_at IS NOT NULL)';
        $started = '(departure_started_at IS NOT NULL OR checked_in_at IS NOT NULL OR hospital_checked_out_at IS NOT NULL)';
        $notStarted = '(departure_started_at IS NULL AND checked_in_at IS NULL AND hospital_checked_out_at IS NULL)';

        $row = $this->scopedQuery($hospitalId)
            ->selectRaw(
                "SUM(CASE WHEN {$open} AND doc_date > ? AND doc_date <= ? THEN 1 ELSE 0 END) as upcoming_count,
                 SUM(CASE WHEN {$open} AND doc_date = ? AND {$notStarted} THEN 1 ELSE 0 END) as pending_count,
                 SUM(CASE WHEN {$open} AND doc_date <= ? AND {$started} THEN 1 ELSE 0 END) as in_progress_count,
                 SUM(CASE WHEN {$open} AND backlog_resolved_at IS NULL AND doc_date < ? THEN 1 ELSE 0 END) as overdue_count,
                 SUM(CASE WHEN {$completed} THEN 1 ELSE 0 END) as completed_count",
                [$today, $until, $today, $today, $today],
            )
            ->first();

        return [
            PortalTransactionTab::UPCOMING => (int) ($row->upcoming_count ?? 0),
            PortalTransactionTab::PENDING => (int) ($row->pending_count ?? 0),
            PortalTransactionTab::IN_PROGRESS => (int) ($row->in_progress_count ?? 0),
            PortalTransactionTab::OVERDUE => (int) ($row->overdue_count ?? 0),
            PortalTransactionTab::COMPLETED => (int) ($row->completed_count ?? 0),
        ];
    }

    public function paginatedForTab(
        int $hospitalId,
        string $tab,
        PortalListFilters $filters,
        int $perPage = 20,
    ): LengthAwarePaginator {
        $tab = PortalTransactionTab::normalize($tab);
        $query = $this->scopedQuery($hospitalId)
            ->with(['wasteType:id,waste_name']);

        $this->applyListFilters($query, $filters);

        if ($filters->hasSearch()) {
            $query->orderByDesc('doc_date')->orderByDesc('id');
        } else {
            $this->applyTabFilter($query, $tab);
            $this->applyTabOrdering($query, $tab);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @return Collection<int, WasteType>
     */
    public function wasteTypesForHospital(int $hospitalId): Collection
    {
        $ids = Transaction::query()
            ->where('hospital_id', $hospitalId)
            ->where('inactive', 0)
            ->whereNotNull('waste_type_id')
            ->distinct()
            ->pluck('waste_type_id');

        if ($ids->isEmpty()) {
            return WasteType::query()->orderBy('waste_name')->get(['id', 'waste_name']);
        }

        return WasteType::query()
            ->whereIn('id', $ids)
            ->orderBy('waste_name')
            ->get(['id', 'waste_name']);
    }

    protected function applyListFilters(Builder $query, PortalListFilters $filters): void
    {
        if ($filters->dateFrom) {
            $query->where('doc_date', '>=', $filters->dateFrom);
        }

        if ($filters->dateTo) {
            $query->where('doc_date', '<=', $filters->dateTo);
        }

        if ($filters->wasteTypeId) {
            $query->where('waste_type_id', $filters->wasteTypeId);
        }

        if ($filters->hasSearch()) {
            $term = $filters->search;
            $query->where(function (Builder $q) use ($term) {
                $q->where('ref_no', 'like', '%'.$term.'%');
                if (ctype_digit($term)) {
                    $q->orWhere('id', (int) $term);
                }
            });
        }
    }

    public function findForPortal(int $hospitalId, int $transactionId): ?Transaction
    {
        return $this->scopedQuery($hospitalId)
            ->with([
                'wasteType:id,waste_name',
                User::identityEager('driver'),
                'transactionWorkers' => fn ($query) => $query
                    ->where('inactive', 0)
                    ->with(User::identityEager()),
                'collectionSatisfaction:id,transaction_id,score,submitted_at',
            ])
            ->find($transactionId);
    }

    /**
     * @return array{key: string, label: string, badge_class: string}
     */
    public function statusBadge(Transaction $transaction): array
    {
        return TransactionListStatus::resolve($transaction);
    }

    public function formatTime(?string $time): ?string
    {
        if (! $time) {
            return null;
        }

        $raw = (string) $time;

        return strlen($raw) >= 5 ? substr($raw, 0, 5) : $raw;
    }

    public function formatActualTime(?\DateTimeInterface $at, ?\DateTimeInterface $docDate = null): ?string
    {
        if ($at === null) {
            return null;
        }

        $moment = Carbon::parse($at)->timezone(config('app.timezone'));
        if ($docDate !== null) {
            $docDay = Carbon::parse($docDate)->startOfDay();
            if (! $moment->copy()->startOfDay()->equalTo($docDay)) {
                return $moment->format('d/m/Y H:i');
            }
        }

        return $moment->format('H:i');
    }

    /**
     * @return array{line_user_id: string, display_name: ?string, line_label: ?string}|null
     */
    public function confirmationConfirmer(Transaction $transaction): ?array
    {
        $confirmation = TransactionCustomerConfirmation::query()
            ->where('transaction_id', $transaction->id)
            ->first();

        if ($confirmation === null || ! $confirmation->isConfirmed()) {
            return null;
        }

        $lineUserId = trim((string) ($confirmation->confirmed_by_line_user_id ?? ''));
        if ($lineUserId === '') {
            return null;
        }

        $displayName = HospitalLineRecipient::query()
            ->where('hospital_id', $transaction->hospital_id)
            ->where('line_user_id', $lineUserId)
            ->value('display_name');

        if (! is_string($displayName) || $displayName === '') {
            $displayName = HospitalPortalAccess::query()
                ->active()
                ->where('hospital_id', $transaction->hospital_id)
                ->where('auth_type', HospitalPortalAccess::AUTH_LINE)
                ->where('line_user_id', $lineUserId)
                ->value('display_name');
        }

        $displayName = is_string($displayName) && $displayName !== '' ? $displayName : null;

        return [
            'line_user_id' => $lineUserId,
            'display_name' => $displayName,
            'line_label' => LineUserDisplay::label($lineUserId, $displayName),
        ];
    }

    protected function scopedQuery(int $hospitalId): Builder
    {
        $query = Transaction::query()
            ->where('hospital_id', $hospitalId)
            ->where('inactive', 0);

        if (SchemaCache::hasColumn('tb_transaction', 'sync_status')) {
            $query->where(function (Builder $q) {
                $q->whereNull('sync_status')
                    ->orWhere('sync_status', '!=', OfflineTransactionSyncStatus::FAILED);
            });
        }

        return $query;
    }

    protected function applyTabFilter(Builder $query, string $tab): void
    {
        $today = now()->startOfDay()->toDateString();
        $until = now()->startOfDay()->addMonths((int) config('portal.upcoming_months', 12))->toDateString();

        match ($tab) {
            PortalTransactionTab::ALL => null,
            PortalTransactionTab::COMPLETED => PortalCustomerCompletion::applyCompletedScope($query),
            PortalTransactionTab::UPCOMING => $query
                ->tap(fn ($q) => PortalCustomerCompletion::applyOpenScope($q))
                ->where('doc_date', '>', $today)
                ->where('doc_date', '<=', $until),
            PortalTransactionTab::OVERDUE => $query
                ->tap(fn ($q) => PortalCustomerCompletion::applyOpenScope($q))
                ->whereNull('backlog_resolved_at')
                ->where('doc_date', '<', $today),
            PortalTransactionTab::IN_PROGRESS => $query
                ->tap(fn ($q) => PortalCustomerCompletion::applyOpenScope($q))
                ->where('doc_date', '<=', $today)
                ->where(function (Builder $q) {
                    $q->whereNotNull('departure_started_at')
                        ->orWhereNotNull('checked_in_at')
                        ->orWhereNotNull('hospital_checked_out_at');
                }),
            PortalTransactionTab::PENDING => $query
                ->tap(fn ($q) => PortalCustomerCompletion::applyOpenScope($q))
                ->whereDate('doc_date', $today)
                ->whereNull('departure_started_at')
                ->whereNull('checked_in_at')
                ->whereNull('hospital_checked_out_at'),
            default => $query,
        };
    }

    protected function applyTabOrdering(Builder $query, string $tab): void
    {
        if ($tab === PortalTransactionTab::ALL) {
            $query->orderByDesc('doc_date')->orderByDesc('id');

            return;
        }

        if ($tab === PortalTransactionTab::COMPLETED) {
            $query->orderByDesc('doc_date')
                ->orderByDesc('hospital_checked_out_at')
                ->orderByDesc('customer_confirmed_at');

            return;
        }

        $query->orderBy('doc_date')->orderBy('time_in');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function resolutionEventsForTransaction(int $transactionId): array
    {
        return TransactionBacklogResolution::query()
            ->with(['resolver:id,full_name,uname'])
            ->where(function (Builder $q) use ($transactionId): void {
                $q->where('source_transaction_id', $transactionId)
                    ->orWhere('target_transaction_id', $transactionId);
            })
            ->orderByDesc('resolved_at')
            ->get()
            ->map(fn ($row) => [
                'action' => $row->action,
                'action_label' => TransactionBacklogReason::actionLabel($row->action),
                'reason_code' => $row->reason_code,
                'reason_label' => TransactionBacklogReason::label($row->reason_code),
                'reason_note' => $row->reason_note,
                'target_doc_date' => $row->target_doc_date?->format('d/m/Y'),
                'resolved_at' => $row->resolved_at?->format('d/m/Y H:i'),
                'resolved_by_name' => trim((string) ($row->resolver?->full_name ?: $row->resolver?->uname)),
                'source_transaction_id' => (int) $row->source_transaction_id,
                'target_transaction_id' => $row->target_transaction_id ? (int) $row->target_transaction_id : null,
            ])
            ->all();
    }
}
