<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CollectionCancelRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Mobile\MobileFactoryOpsUserPolicy;
use App\Support\CollectionCancelPolicy;
use App\Support\CollectionCancelReason;
use App\Support\CollectionCancelStatus;
use App\Support\SchemaCache;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CollectionCancelRequestService
{
    /**
     * @param  array{transaction_id: int, reason_code: string, reason_note?: ?string, latitude?: mixed, longitude?: mixed}  $input
     * @return array{ok: bool, message: string, http?: int, request?: array<string, mixed>}
     */
    public function submit(array $input, User $user): array
    {
        if (! SchemaCache::hasTable('tb_collection_cancel_requests')) {
            return ['ok' => false, 'message' => 'ระบบขอยกเลิกยังไม่พร้อม', 'http' => 503];
        }

        $txId = (int) ($input['transaction_id'] ?? 0);
        $reasonCode = trim((string) ($input['reason_code'] ?? ''));
        $reasonNote = trim((string) ($input['reason_note'] ?? ''));

        if ($txId < 1) {
            return ['ok' => false, 'message' => 'ไม่พบรายการเก็บขน', 'http' => 422];
        }
        if (! CollectionCancelReason::isValid($reasonCode)) {
            return ['ok' => false, 'message' => 'กรุณาเลือกเหตุผล', 'http' => 422];
        }
        if (CollectionCancelReason::noteRequired($reasonCode) && $reasonNote === '') {
            return ['ok' => false, 'message' => 'กรุณาระบุเหตุผลเพิ่มเติม', 'http' => 422];
        }

        return DB::transaction(function () use ($txId, $reasonCode, $reasonNote, $input, $user) {
            $tx = Transaction::query()->lockForUpdate()->find($txId);
            if ($tx === null) {
                return ['ok' => false, 'message' => 'ไม่พบรายการเก็บขน', 'http' => 404];
            }

            if (! CollectionCancelPolicy::canSubmit($user, $tx)) {
                return ['ok' => false, 'message' => 'ไม่มีสิทธิ์ขอยกเลิกรายการนี้', 'http' => 403];
            }

            $gate = $this->submitEligibility($tx);
            if ($gate !== null) {
                return $gate;
            }

            $pending = CollectionCancelRequest::query()
                ->where('transaction_id', $txId)
                ->where('status', CollectionCancelStatus::PENDING)
                ->lockForUpdate()
                ->first();
            if ($pending !== null) {
                return ['ok' => false, 'message' => 'มีคำขอรออนุมัติอยู่แล้ว', 'http' => 422];
            }

            $row = CollectionCancelRequest::query()->create([
                'transaction_id' => $txId,
                'user_id' => (int) $user->id,
                'route_parent_zone_id' => $tx->route_parent_zone_id
                    ? (int) $tx->route_parent_zone_id
                    : null,
                'reason_code' => $reasonCode,
                'reason_note' => $reasonNote !== '' ? mb_substr($reasonNote, 0, 500) : null,
                'status' => CollectionCancelStatus::PENDING,
                'latitude' => $this->optionalCoord($input['latitude'] ?? null),
                'longitude' => $this->optionalCoord($input['longitude'] ?? null),
            ]);

            return [
                'ok' => true,
                'message' => 'ส่งคำขอยกเลิกแล้ว — รอฝ่ายปฏิบัติการโรงอนุมัติ',
                'request' => $this->toApiRow($row),
            ];
        });
    }

    /**
     * @return array{ok: bool, message: string, http?: int}
     */
    public function withdraw(int $id, User $user): array
    {
        $row = CollectionCancelRequest::query()->find($id);
        if ($row === null) {
            return ['ok' => false, 'message' => 'ไม่พบคำขอ', 'http' => 404];
        }
        if ((int) $row->user_id !== (int) $user->id && ! $user->bypassesMobileEmployeeScope()) {
            return ['ok' => false, 'message' => 'ถอนได้เฉพาะคำขอของตนเอง', 'http' => 403];
        }
        if (! $row->isPending()) {
            return ['ok' => false, 'message' => 'ถอนได้เฉพาะคำขอที่รออนุมัติ', 'http' => 422];
        }

        $row->update(['status' => CollectionCancelStatus::WITHDRAWN]);

        return ['ok' => true, 'message' => 'ถอนคำขอยกเลิกแล้ว'];
    }

    /**
     * @return array{ok: bool, message: string, http?: int}
     */
    public function approve(int $id, User $reviewer): array
    {
        if (! SchemaCache::hasTable('tb_collection_cancel_requests')) {
            return ['ok' => false, 'message' => 'ระบบขอยกเลิกยังไม่พร้อม', 'http' => 503];
        }

        return DB::transaction(function () use ($id, $reviewer) {
            $row = CollectionCancelRequest::query()->lockForUpdate()->find($id);
            if ($row === null) {
                return ['ok' => false, 'message' => 'ไม่พบคำขอ', 'http' => 404];
            }
            if (! $row->isPending()) {
                return ['ok' => false, 'message' => 'คำขอนี้ดำเนินการแล้ว', 'http' => 422];
            }
            if (! CollectionCancelPolicy::canReview($reviewer, $row->route_parent_zone_id)) {
                return ['ok' => false, 'message' => 'ไม่มีสิทธิ์อนุมัติคำขอนี้', 'http' => 403];
            }

            $tx = Transaction::query()->lockForUpdate()->find((int) $row->transaction_id);
            if ($tx === null) {
                return ['ok' => false, 'message' => 'ไม่พบรายการเก็บขน', 'http' => 404];
            }
            if ((int) $tx->inactive === 1) {
                $row->update([
                    'status' => CollectionCancelStatus::APPROVED,
                    'reviewed_by' => (int) $reviewer->id,
                    'reviewed_at' => now(),
                    'reject_reason' => null,
                ]);

                return ['ok' => true, 'message' => 'รายการถูกยกเลิกอยู่แล้ว'];
            }
            if ($tx->completed_at !== null) {
                return ['ok' => false, 'message' => 'รายการนี้เสร็จสิ้นแล้ว ยกเลิกไม่ได้', 'http' => 422];
            }

            $tx->inactive = 1;
            $tx->update_by = (int) $reviewer->id;
            $tx->save();

            $row->update([
                'status' => CollectionCancelStatus::APPROVED,
                'reviewed_by' => (int) $reviewer->id,
                'reviewed_at' => now(),
                'reject_reason' => null,
            ]);

            if (SchemaCache::hasTable('tb_audit_logs')) {
                AuditLog::logActivity(
                    'collection_cancel_approve',
                    'อนุมัติขอยกเลิกเก็บขน #'.($tx->ref_no ?: $tx->id),
                    [
                        'request_id' => $row->id,
                        'transaction_id' => $tx->id,
                        'reason_code' => $row->reason_code,
                        'reason_note' => $row->reason_note,
                    ],
                    $tx,
                    (int) $reviewer->id,
                );
            }

            return ['ok' => true, 'message' => 'อนุมัติแล้ว — รายการถูกยกเลิก'];
        });
    }

    /**
     * @return array{ok: bool, message: string, http?: int}
     */
    public function reject(int $id, User $reviewer, ?string $reason = null): array
    {
        $row = CollectionCancelRequest::query()->find($id);
        if ($row === null) {
            return ['ok' => false, 'message' => 'ไม่พบคำขอ', 'http' => 404];
        }
        if (! $row->isPending()) {
            return ['ok' => false, 'message' => 'คำขอนี้ดำเนินการแล้ว', 'http' => 422];
        }
        if (! CollectionCancelPolicy::canReview($reviewer, $row->route_parent_zone_id)) {
            return ['ok' => false, 'message' => 'ไม่มีสิทธิ์ปฏิเสธคำขอนี้', 'http' => 403];
        }

        $reason = trim((string) $reason);
        $row->update([
            'status' => CollectionCancelStatus::REJECTED,
            'reviewed_by' => (int) $reviewer->id,
            'reviewed_at' => now(),
            'reject_reason' => $reason !== '' ? mb_substr($reason, 0, 500) : null,
        ]);

        if (SchemaCache::hasTable('tb_audit_logs')) {
            AuditLog::logActivity(
                'collection_cancel_reject',
                'ปฏิเสธขอยกเลิกเก็บขน #'.$row->transaction_id,
                [
                    'request_id' => $row->id,
                    'transaction_id' => $row->transaction_id,
                    'reject_reason' => $row->reject_reason,
                ],
                null,
                (int) $reviewer->id,
            );
        }

        return ['ok' => true, 'message' => 'ปฏิเสธคำขอยกเลิกแล้ว — พนักงานทำรายการต่อได้'];
    }

    /**
     * @return Collection<int, CollectionCancelRequest>
     */
    public function listForReviewer(User $user, string $status = 'pending', int $limit = 150): Collection
    {
        if (! SchemaCache::hasTable('tb_collection_cancel_requests')) {
            return collect();
        }

        $query = CollectionCancelRequest::query()
            ->with([
                'requester:id,full_name,uname,user_code',
                'reviewer:id,full_name,uname',
                'transaction:id,ref_no,doc_date,hospital_id,factory_id,driver_id,route_parent_zone_id,checked_in_at,inactive',
                'transaction.hospital:id,hospital_name',
                'workRoute:id,parent_zone_name,parent_zone_code',
            ])
            ->orderByDesc('id')
            ->limit($limit);

        if ($status === 'pending' || $status === '') {
            $query->where('status', CollectionCancelStatus::PENDING);
        } elseif ($status !== 'all' && in_array($status, CollectionCancelStatus::ALL, true)) {
            $query->where('status', $status);
        }

        $routeIds = CollectionCancelPolicy::reviewRouteIds($user);
        if ($routeIds === []) {
            return collect();
        }
        if ($routeIds !== null) {
            $query->where(function ($q) use ($routeIds) {
                $q->whereIn('route_parent_zone_id', $routeIds)
                    ->orWhereNull('route_parent_zone_id');
            });
        }

        return $query->get();
    }

    public function pendingCountForUser(User $user): int
    {
        if (! SchemaCache::hasTable('tb_collection_cancel_requests')) {
            return 0;
        }

        if (! $user->bypassesMobileEmployeeScope()
            && ! app(MobileFactoryOpsUserPolicy::class)->isFactoryOpsUser($user)) {
            return 0;
        }

        $query = CollectionCancelRequest::query()->where('status', CollectionCancelStatus::PENDING);
        $routeIds = CollectionCancelPolicy::reviewRouteIds($user);
        if ($routeIds === []) {
            return 0;
        }
        if ($routeIds !== null) {
            $query->where(function ($q) use ($routeIds) {
                $q->whereIn('route_parent_zone_id', $routeIds)
                    ->orWhereNull('route_parent_zone_id');
            });
        }

        return (int) $query->count();
    }

    /**
     * @param  list<int>  $transactionIds
     * @return array<int, array<string, mixed>>
     */
    public function latestByTransactionIds(array $transactionIds): array
    {
        if ($transactionIds === [] || ! SchemaCache::hasTable('tb_collection_cancel_requests')) {
            return [];
        }

        $rows = CollectionCancelRequest::query()
            ->whereIn('transaction_id', $transactionIds)
            ->orderByDesc('id')
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $tid = (int) $row->transaction_id;
            if (isset($out[$tid])) {
                continue;
            }
            $out[$tid] = $this->toApiRow($row);
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiRow(CollectionCancelRequest $row): array
    {
        $tx = $row->relationLoaded('transaction') ? $row->transaction : null;

        return [
            'id' => (int) $row->id,
            'transaction_id' => (int) $row->transaction_id,
            'status' => $row->status,
            'status_label' => $row->statusLabel(),
            'reason_code' => $row->reason_code,
            'reason_label' => $row->reasonLabel(),
            'reason_note' => $row->reason_note,
            'reject_reason' => $row->reject_reason,
            'requested_at' => optional($row->created_at)?->toIso8601String(),
            'reviewed_at' => optional($row->reviewed_at)?->toIso8601String(),
            'requester_name' => $row->relationLoaded('requester')
                ? ($row->requester?->full_name ?: $row->requester?->uname)
                : null,
            'reviewer_name' => $row->relationLoaded('reviewer')
                ? ($row->reviewer?->full_name ?: $row->reviewer?->uname)
                : null,
            'hospital_name' => $tx?->hospital?->hospital_name,
            'ref_no' => $tx?->ref_no,
            'doc_date' => $tx?->doc_date ? substr((string) $tx->doc_date, 0, 10) : null,
            'route_parent_zone_id' => $row->route_parent_zone_id,
        ];
    }

    /**
     * @return array{ok: bool, message: string, http: int}|null
     */
    private function submitEligibility(Transaction $tx): ?array
    {
        if ((int) $tx->inactive === 1) {
            return ['ok' => false, 'message' => 'รายการนี้ถูกยกเลิกแล้ว', 'http' => 422];
        }
        if ($tx->completed_at !== null) {
            return ['ok' => false, 'message' => 'รายการนี้เสร็จสิ้นแล้ว', 'http' => 422];
        }
        if ($tx->hospital_checked_out_at !== null) {
            return ['ok' => false, 'message' => 'เช็คเอาท์จากโรงพยาบาลแล้ว — ขอยกเลิกไม่ได้', 'http' => 422];
        }
        $docDate = substr((string) $tx->doc_date, 0, 10);
        if ($docDate !== now()->toDateString()) {
            return ['ok' => false, 'message' => 'ขอยกเลิกได้เฉพาะงานวันนี้', 'http' => 422];
        }
        if ($tx->checked_in_at === null) {
            return ['ok' => false, 'message' => 'ต้องเช็คอินถึงหน้างานก่อนจึงขอยกเลิกได้', 'http' => 422];
        }

        return null;
    }

    private function optionalCoord(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (! is_numeric($value)) {
            return null;
        }
        $n = (float) $value;
        if ($n < -180 || $n > 180) {
            return null;
        }

        return $n;
    }
}
