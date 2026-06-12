<?php

namespace App\Services;

use App\Models\Transaction;
use App\Support\AuditLogRecorder;
use App\Support\TransactionBulkStatus;
use App\Support\TransactionListStatus;
use App\Support\TransactionRefNo;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TransactionBulkStatusService
{
    public function __construct(
        private readonly CollectionSurveyService $collectionSurvey,
    ) {}

    /**
     * @param  list<int>  $ids
     * @return array{processed: int, skipped: list<array{id: int, name: string, reason: string}>, updated_ids: list<int>}
     */
    public function apply(array $ids, string $targetStatus, ?int $updateBy = null): array
    {
        if (! TransactionBulkStatus::isValid($targetStatus)) {
            throw new \InvalidArgumentException('สถานะไม่ถูกต้อง');
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));
        $items = Transaction::query()->whereIn('id', $ids)->get()->keyBy('id');

        $processed = 0;
        $skipped = [];
        $updatedIds = [];

        DB::transaction(function () use ($ids, $items, $targetStatus, $updateBy, &$processed, &$skipped, &$updatedIds) {
            foreach ($ids as $id) {
                /** @var Transaction|null $transaction */
                $transaction = $items->get($id);
                if (! $transaction) {
                    $skipped[] = ['id' => $id, 'name' => "#{$id}", 'reason' => 'ไม่พบข้อมูล'];

                    continue;
                }

                $label = TransactionRefNo::display($transaction->ref_no, $transaction->id);
                $reason = TransactionBulkStatus::skipReason($transaction);
                if ($reason !== null) {
                    $skipped[] = ['id' => $id, 'name' => $label, 'reason' => $reason];

                    continue;
                }

                $alreadyAtTarget = $this->isAlreadyAtTarget($transaction, $targetStatus);
                if ($alreadyAtTarget) {
                    $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'อยู่ในสถานะนี้แล้ว'];

                    continue;
                }

                $this->applyToTransaction($transaction, $targetStatus, $updateBy);
                $updatedIds[] = (int) $transaction->id;
                $processed++;
            }
        });

        if ($processed > 0) {
            AuditLogRecorder::recordBulk(
                'transactions',
                'bulk_status_'.$targetStatus,
                $processed,
                $updatedIds,
                $skipped,
            );
        }

        return [
            'processed' => $processed,
            'skipped' => $skipped,
            'updated_ids' => $updatedIds,
        ];
    }

    /**
     * เช็คอินที่โรงกำจัด (ทดสอบเว็บ) — เติมทุกขั้นก่อนหน้า + factory_checked_in_at
     *
     * @param  list<int>  $ids
     * @return array{processed: int, skipped: list<array{id: int, name: string, reason: string}>, updated_ids: list<int>}
     */
    public function applyFactoryCheckInAtFactory(array $ids, ?int $updateBy = null): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $items = Transaction::query()->whereIn('id', $ids)->get()->keyBy('id');

        $processed = 0;
        $skipped = [];
        $updatedIds = [];

        DB::transaction(function () use ($ids, $items, $updateBy, &$processed, &$skipped, &$updatedIds) {
            foreach ($ids as $id) {
                /** @var Transaction|null $transaction */
                $transaction = $items->get($id);
                if (! $transaction) {
                    $skipped[] = ['id' => $id, 'name' => "#{$id}", 'reason' => 'ไม่พบข้อมูล'];

                    continue;
                }

                $label = TransactionRefNo::display($transaction->ref_no, $transaction->id);
                $reason = TransactionBulkStatus::skipReason($transaction);
                if ($reason !== null) {
                    $skipped[] = ['id' => $id, 'name' => $label, 'reason' => $reason];

                    continue;
                }

                if ($transaction->factory_checked_in_at) {
                    $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'เช็คอินที่โรงกำจัดแล้ว'];

                    continue;
                }

                $now = now();
                $this->ensureDepartureStarted($transaction, $now);
                $this->ensureCheckedIn($transaction, $now);
                $this->ensureHospitalCheckedOut($transaction, $now);
                $transaction->factory_checked_in_at = $this->timestampForRow($transaction, $now);

                if ($updateBy) {
                    $transaction->update_by = $updateBy;
                }

                $transaction->save();
                $updatedIds[] = (int) $transaction->id;
                $processed++;
            }
        });

        if ($processed > 0) {
            AuditLogRecorder::recordBulk(
                'transactions',
                'bulk_status_factory_checked_in',
                $processed,
                $updatedIds,
                $skipped,
            );
        }

        return [
            'processed' => $processed,
            'skipped' => $skipped,
            'updated_ids' => $updatedIds,
        ];
    }

    private function isAlreadyAtTarget(Transaction $transaction, string $targetStatus): bool
    {
        return match ($targetStatus) {
            'in_progress' => TransactionListStatus::hasCheckedIn($transaction)
                && ! TransactionListStatus::hasHospitalCheckedOut($transaction),
            'en_route_factory' => TransactionListStatus::isEnRouteToFactory($transaction),
            'completed' => TransactionListStatus::hasCompleted($transaction),
            'cancelled' => (int) $transaction->inactive === 1,
            default => false,
        };
    }

    private function applyToTransaction(Transaction $transaction, string $targetStatus, ?int $updateBy): void
    {
        if ($targetStatus === 'cancelled') {
            $transaction->inactive = 1;
            if ($updateBy) {
                $transaction->update_by = $updateBy;
            }
            $transaction->save();

            return;
        }

        $now = now();

        if ($targetStatus === 'in_progress' || $targetStatus === 'en_route_factory' || $targetStatus === 'completed') {
            $this->ensureDepartureStarted($transaction, $now);
            $this->ensureCheckedIn($transaction, $now);
        }

        if ($targetStatus === 'en_route_factory' || $targetStatus === 'completed') {
            $this->ensureHospitalCheckedOut($transaction, $now);
        }

        if ($targetStatus === 'completed') {
            $transaction->completed_at = $now;
        }

        if ($updateBy) {
            $transaction->update_by = $updateBy;
        }

        $transaction->save();
    }

    private function ensureDepartureStarted(Transaction $transaction, Carbon $now): void
    {
        if ($transaction->departure_started_at) {
            return;
        }

        $transaction->departure_started_at = $this->timestampForRow($transaction, $now);
        if (! $transaction->next_hospital_id) {
            $transaction->next_hospital_id = $transaction->hospital_id;
        }
    }

    private function ensureCheckedIn(Transaction $transaction, Carbon $now): void
    {
        if ($transaction->checked_in_at) {
            return;
        }

        $transaction->checked_in_at = $this->timestampForRow($transaction, $now);
    }

    private function ensureHospitalCheckedOut(Transaction $transaction, Carbon $now): void
    {
        if ($transaction->hospital_checked_out_at) {
            return;
        }

        $ts = $this->timestampForRow($transaction, $now);
        $transaction->hospital_checked_out_at = $ts;
        $transaction->time_out = $ts->format('H:i');
        if (! $transaction->track_expires_at || $transaction->track_expires_at->isFuture()) {
            $transaction->track_expires_at = $ts;
        }
        $this->collectionSurvey->prepareSurveyToken($transaction);
    }

    /**
     * งานค้าง (doc_date ในอดีต) ใช้เวลาตามแผนในวันนั้น — งานวันนี้ใช้เวลาปัจจุบัน
     */
    private function timestampForRow(Transaction $transaction, Carbon $now): Carbon
    {
        $docDate = $transaction->doc_date
            ? Carbon::parse($transaction->doc_date)->startOfDay()
            : $now->copy()->startOfDay();

        if ($docDate->lt($now->copy()->startOfDay())) {
            $planned = $transaction->time_out ?: $transaction->time_in;
            if (is_string($planned) && preg_match('/^\d{2}:\d{2}/', $planned)) {
                [$hour, $minute] = array_map('intval', explode(':', substr($planned, 0, 5)));

                return $docDate->copy()->setTime($hour, $minute);
            }

            return $docDate->copy()->setTime(17, 0);
        }

        return $now->copy();
    }
}
