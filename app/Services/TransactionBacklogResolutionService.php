<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionBacklogResolution;
use App\Models\TransactionWorker;
use App\Models\User;
use App\Support\AuditLogRecorder;
use App\Support\BacklogResolutionPolicy;
use App\Support\TransactionBacklogReason;
use App\Support\TransactionBacklogScope;
use App\Support\TransactionEditEligibility;
use App\Support\TransactionListStatus;
use App\Support\TransactionRefNo;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TransactionBacklogResolutionService
{
    public function __construct(
        private readonly BacklogResolutionLineNotifier $lineNotifier,
    ) {}

    /**
     * @param  list<int>  $ids
     * @return array{
     *   batch_id: string,
     *   processed: int,
     *   skipped: list<array{id: int, name: string, reason: string}>,
     *   resolutions: list<array<string, mixed>>
     * }
     */
    public function apply(
        array $ids,
        string $action,
        string $reasonCode,
        ?string $reasonNote,
        ?string $targetDocDate,
        User $resolver,
        string $client = 'web',
        bool $sendLine = true,
    ): array {
        if (! TransactionBacklogScope::isValidAction($action)) {
            throw new InvalidArgumentException('action ไม่ถูกต้อง');
        }

        if (! TransactionBacklogReason::isValid($reasonCode)) {
            throw new InvalidArgumentException('reason_code ไม่ถูกต้อง');
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            throw new InvalidArgumentException('ต้องเลือกอย่างน้อย 1 รายการ');
        }

        if (count($ids) > TransactionBacklogScope::MAX_BATCH) {
            throw new InvalidArgumentException('เลือกได้สูงสุด '.TransactionBacklogScope::MAX_BATCH.' รายการต่อครั้ง');
        }

        $today = now()->format('Y-m-d');
        $resolvedTargetDate = $this->resolveTargetDocDate($action, $targetDocDate, $today);

        if ($action !== 'cancel' && $resolvedTargetDate === null) {
            throw new InvalidArgumentException('ต้องระบุ target_doc_date สำหรับการรวมวัน');
        }

        $batchId = (string) Str::uuid();
        $items = Transaction::query()->whereIn('id', $ids)->get()->keyBy('id');
        $processed = 0;
        $skipped = [];
        $resolutions = [];
        $allowInProgressCancel = $action === 'cancel'
            && BacklogResolutionPolicy::canForceCancelInProgress($resolver);

        /** @var array<string, Transaction> $batchTargets hospital_id|date => primary row */
        $batchTargets = [];

        /** @var list<array{source_id: int, result: array<string, mixed>}> $pendingNotifications */
        $pendingNotifications = [];

        DB::transaction(function () use (
            $ids, $items, $action, $reasonCode, $reasonNote, $resolvedTargetDate, $resolver,
            $client, $batchId, $today, $sendLine, $allowInProgressCancel,
            &$processed, &$skipped, &$resolutions, &$batchTargets, &$pendingNotifications
        ) {
            foreach ($ids as $id) {
                /** @var Transaction|null $source */
                $source = $items->get($id);
                if (! $source) {
                    $skipped[] = ['id' => $id, 'name' => "#{$id}", 'reason' => 'ไม่พบข้อมูล'];

                    continue;
                }

                $label = TransactionRefNo::display($source->ref_no, $source->id);
                $skip = TransactionBacklogScope::skipReason($source, $today, $allowInProgressCancel);
                if ($skip !== null) {
                    $skipped[] = ['id' => $id, 'name' => $label, 'reason' => $skip];

                    continue;
                }

                $forceInProgress = $allowInProgressCancel
                    && TransactionListStatus::hasOperationalActivity($source);
                if ($forceInProgress) {
                    Log::warning('[BACKLOG_RESOLVE] admin force-cancel in-progress', [
                        'user_id' => $resolver->id,
                        'transaction_id' => $source->id,
                        'ref_no' => $source->ref_no,
                        'reason_code' => $reasonCode,
                    ]);
                }

                $result = match ($action) {
                    'cancel' => $this->applyCancel(
                        $source,
                        $batchId,
                        $action,
                        $reasonCode,
                        $reasonNote,
                        $resolver,
                        $client,
                        $forceInProgress,
                    ),
                    default => $this->applyMerge(
                        $source,
                        $resolvedTargetDate,
                        $batchId,
                        $action,
                        $reasonCode,
                        $reasonNote,
                        $resolver,
                        $client,
                        $batchTargets,
                    ),
                };

                $processed++;
                $resolutions[] = $result;

                if ($sendLine) {
                    $pendingNotifications[] = ['source_id' => $source->id, 'result' => $result];
                }
            }
        });

        // แจ้ง LINE หลังส่ง HTTP response แล้ว — ถ้ายิง sync ก่อน return
        // มือถือยังเจอ 502 เมื่อ LINE/เครือข่ายช้า แม้ commit ไปแล้ว
        foreach ($pendingNotifications as $pending) {
            $sourceId = $pending['source_id'];
            $result = $pending['result'];
            dispatch(function () use ($sourceId, $result, $resolver, $reasonCode, $reasonNote): void {
                $this->notifyAfterCommit($sourceId, $result, $resolver, $reasonCode, $reasonNote);
            })->afterResponse();
        }

        if ($processed > 0) {
            AuditLogRecorder::recordWorkflow('backlog_resolve_batch', 'transactions.resolve-backlog', null, [
                'batch_id' => $batchId,
                'action' => $action,
                'reason_code' => $reasonCode,
                'processed' => $processed,
                'source_ids' => array_column($resolutions, 'source_transaction_id'),
            ]);
        }

        return [
            'batch_id' => $batchId,
            'processed' => $processed,
            'skipped' => $skipped,
            'resolutions' => $resolutions,
        ];
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function notifyAfterCommit(
        int $sourceId,
        array $result,
        User $resolver,
        string $reasonCode,
        ?string $reasonNote,
    ): void {
        try {
            $source = Transaction::query()->with('hospital')->find($sourceId);
            if (! $source) {
                return;
            }

            $this->lineNotifier->notify(
                $source,
                $result['stored_action'],
                isset($result['target_transaction_id'])
                    ? Transaction::find($result['target_transaction_id'])
                    : null,
                $result['target_doc_date'] ? Carbon::parse($result['target_doc_date']) : null,
                $resolver,
                $reasonCode,
                $reasonNote,
            );
        } catch (\Throwable $e) {
            Log::warning('[BACKLOG_RESOLVE] line notify failed', [
                'source_transaction_id' => $sourceId,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<string, Transaction>  $batchTargets
     * @return array<string, mixed>
     */
    private function applyCancel(
        Transaction $source,
        string $batchId,
        string $action,
        string $reasonCode,
        ?string $reasonNote,
        User $resolver,
        string $client,
        bool $forceInProgress = false,
    ): array {
        $now = now();
        $source->inactive = 1;
        $source->backlog_resolved_at = $now;
        $source->merged_into_transaction_id = null;
        $source->update_by = $resolver->id;
        $source->save();

        $resolution = $this->storeResolution(
            $source,
            $batchId,
            $action,
            null,
            null,
            $reasonCode,
            $reasonNote,
            $resolver,
            $client,
            [
                'source_doc_date' => $source->doc_date?->toDateString(),
                'force_in_progress_cancel' => $forceInProgress,
            ],
        );

        AuditLogRecorder::recordWorkflow('backlog_resolve_cancel', 'transactions.resolve-backlog', $source, [
            'resolution_id' => $resolution->id,
            'batch_id' => $batchId,
            'reason_code' => $reasonCode,
            'reason_note' => $reasonNote,
            'resolved_by_name' => $resolver->full_name ?: $resolver->uname,
            'force_in_progress_cancel' => $forceInProgress,
        ]);

        return $this->resolutionPayload($resolution, $action);
    }

    /**
     * @param  array<string, Transaction>  $batchTargets
     * @return array<string, mixed>
     */
    private function applyMerge(
        Transaction $source,
        Carbon $targetDocDate,
        string $batchId,
        string $action,
        string $reasonCode,
        ?string $reasonNote,
        User $resolver,
        string $client,
        array &$batchTargets,
    ): array {
        $cacheKey = $source->hospital_id.'|'.$targetDocDate->toDateString();
        $target = $batchTargets[$cacheKey] ?? $this->findPrimaryTarget($source, $targetDocDate);

        $storedAction = $action;
        if (! $target) {
            $target = $this->createMergeTarget($source, $targetDocDate, $resolver, $reasonCode, $reasonNote);
            $storedAction = 'reschedule';
        } else {
            $this->appendMergeNote($target, $source, $resolver, $reasonCode, $reasonNote);
            $target->update_by = $resolver->id;
            $target->save();
        }

        $batchTargets[$cacheKey] = $target;

        $now = now();
        $source->inactive = 1;
        $source->backlog_resolved_at = $now;
        $source->merged_into_transaction_id = $target->id;
        $source->update_by = $resolver->id;
        $source->save();

        $resolution = $this->storeResolution(
            $source,
            $batchId,
            $storedAction,
            $target,
            $targetDocDate,
            $reasonCode,
            $reasonNote,
            $resolver,
            $client,
            [
                'source_doc_date' => $source->doc_date?->toDateString(),
                'target_ref' => TransactionRefNo::display($target->ref_no, $target->id),
            ],
        );

        AuditLogRecorder::recordWorkflow('backlog_resolve_merge', 'transactions.resolve-backlog', $source, [
            'resolution_id' => $resolution->id,
            'batch_id' => $batchId,
            'target_id' => $target->id,
            'target_doc_date' => $targetDocDate->toDateString(),
            'reason_code' => $reasonCode,
            'reason_note' => $reasonNote,
            'resolved_by_name' => $resolver->full_name ?: $resolver->uname,
        ]);

        return $this->resolutionPayload($resolution, $storedAction);
    }

    private function findPrimaryTarget(Transaction $source, Carbon $targetDocDate): ?Transaction
    {
        $candidates = Transaction::query()
            ->where('hospital_id', $source->hospital_id)
            ->whereDate('doc_date', $targetDocDate->toDateString())
            ->where('inactive', 0)
            ->whereNull('completed_at')
            ->whereNull('backlog_resolved_at')
            ->where('id', '!=', $source->id)
            ->orderByRaw('CASE WHEN recurrence_series_id IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('time_in')
            ->orderBy('id')
            ->get();

        foreach ($candidates as $candidate) {
            if (TransactionEditEligibility::isLocked($candidate)) {
                continue;
            }

            if (TransactionListStatus::hasOperationalActivity($candidate)) {
                continue;
            }

            return $candidate;
        }

        return null;
    }

    private function createMergeTarget(
        Transaction $source,
        Carbon $targetDocDate,
        User $resolver,
        string $reasonCode,
        ?string $reasonNote,
    ): Transaction {
        $payload = [
            'inactive' => 0,
            'doc_date' => $targetDocDate->toDateString(),
            'ref_no' => null,
            'hospital_id' => $source->hospital_id,
            'route_parent_zone_id' => $source->route_parent_zone_id,
            'factory_id' => $source->factory_id,
            'driver_id' => $source->driver_id,
            'car_id' => $source->car_id,
            'waste_type_id' => $source->waste_type_id,
            'note' => $this->mergeNoteLine($source, $resolver, $reasonCode, $reasonNote),
            'created_by' => $resolver->id,
            'update_by' => $resolver->id,
            'time_in' => $source->time_in,
            'time_out' => $source->time_out,
            'tankcar' => $source->tankcar,
            'qty' => $source->qty,
            'plan_id' => $source->plan_id,
            'plan_group' => $source->plan_group,
            'contract_id' => $source->contract_id,
            'tn_contract_id' => $source->tn_contract_id,
        ];

        $target = Transaction::create($payload);
        $this->copyWorkersFromSource($source, $target);

        return $target;
    }

    private function copyWorkersFromSource(Transaction $source, Transaction $target): void
    {
        $workers = $source->transactionWorkers()->where('inactive', 0)->orderBy('seq')->get();
        foreach ($workers as $worker) {
            TransactionWorker::create([
                'transaction_id' => $target->id,
                'user_id' => $worker->user_id,
                'role' => $worker->role,
                'seq' => $worker->seq,
                'inactive' => 0,
            ]);
        }
    }

    private function appendMergeNote(
        Transaction $target,
        Transaction $source,
        User $resolver,
        string $reasonCode,
        ?string $reasonNote,
    ): void {
        $line = $this->mergeNoteLine($source, $resolver, $reasonCode, $reasonNote);
        $existing = trim((string) ($target->note ?? ''));
        $target->note = $existing === '' ? $line : $existing."\n".$line;
    }

    private function mergeNoteLine(
        Transaction $source,
        User $resolver,
        string $reasonCode,
        ?string $reasonNote,
    ): string {
        $ref = TransactionRefNo::display($source->ref_no, $source->id);
        $oldDate = $source->doc_date?->format('Y-m-d') ?? '-';
        $name = trim((string) ($resolver->full_name ?: $resolver->uname));
        $reason = TransactionBacklogReason::label($reasonCode);
        $line = "[รวมรายการ] จาก {$ref} วันที่ {$oldDate} โดย {$name} เมื่อ ".now()->format('Y-m-d H:i')." ({$reason})";

        if ($reasonNote !== null && trim($reasonNote) !== '') {
            $line .= ' — '.trim($reasonNote);
        }

        return $line;
    }

    private function storeResolution(
        Transaction $source,
        string $batchId,
        string $action,
        ?Transaction $target,
        ?Carbon $targetDocDate,
        string $reasonCode,
        ?string $reasonNote,
        User $resolver,
        string $client,
        array $meta,
    ): TransactionBacklogResolution {
        return TransactionBacklogResolution::create([
            'batch_id' => $batchId,
            'source_transaction_id' => $source->id,
            'action' => $action,
            'target_transaction_id' => $target?->id,
            'target_doc_date' => $targetDocDate?->toDateString(),
            'reason_code' => $reasonCode,
            'reason_note' => $reasonNote,
            'resolved_by' => $resolver->id,
            'resolved_at' => now(),
            'client' => $client,
            'meta_json' => $meta,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolutionPayload(TransactionBacklogResolution $resolution, string $storedAction): array
    {
        return [
            'resolution_id' => $resolution->id,
            'source_transaction_id' => $resolution->source_transaction_id,
            'target_transaction_id' => $resolution->target_transaction_id,
            'target_doc_date' => $resolution->target_doc_date?->toDateString(),
            'stored_action' => $storedAction,
            'action' => $resolution->action,
        ];
    }

    private function resolveTargetDocDate(string $action, ?string $targetDocDate, string $today): ?Carbon
    {
        return match ($action) {
            'cancel' => null,
            'merge_to_today' => Carbon::parse($today)->startOfDay(),
            'merge_to_date' => $targetDocDate
                ? Carbon::parse($targetDocDate)->startOfDay()
                : null,
            default => null,
        };
    }
}
