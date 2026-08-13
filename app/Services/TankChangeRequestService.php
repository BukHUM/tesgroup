<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Hospital;
use App\Models\TankChangeRequest;
use App\Models\TankQrcode;
use App\Models\User;
use App\Services\Mobile\MobileRemoteConfigService;
use App\Services\Mobile\MobileTankQrResolver;
use App\Support\SchemaCache;
use App\Support\TransactionCollectionMode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TankChangeRequestService
{
    public function __construct(
        private readonly MobileTankQrResolver $tanks,
        private readonly MobileRemoteConfigService $remoteConfig,
    ) {}

    /**
     * @return array{ok: bool, msg?: string, tank?: array<string, mixed>, demo_fallback?: bool}
     */
    public function lookupTank(string $qrcode, ?User $user = null): array
    {
        $qrcode = trim($qrcode);
        $tank = $this->tanks->findActiveByQrcode($qrcode);
        $demoFallback = false;

        if ($tank === null) {
            $allowDemo = $this->isKnownDemoTankQr($qrcode)
                || ($user !== null && $this->allowsDemoTankFallback($user))
                || $this->remoteConfig->isDemoModeEnabled();

            if ($allowDemo) {
                $tank = $this->pickDemoFallbackTank($qrcode);
                $demoFallback = $tank !== null;
            }
        }

        if ($tank === null) {
            return ['ok' => false, 'msg' => 'ไม่พบถัง #'.$qrcode];
        }

        $model = TankQrcode::query()
            ->with(['hospital:id,hospital_name', 'parentZones:id,parent_zone_code,parent_zone_name'])
            ->find((int) $tank->id);

        if ($model === null) {
            return ['ok' => false, 'msg' => 'ไม่พบถัง #'.$qrcode];
        }

        $routes = $model->parentZones
            ->map(static fn ($zone) => trim((string) ($zone->parent_zone_code ?: $zone->parent_zone_name)))
            ->filter()
            ->values()
            ->all();

        $payload = [
            'ok' => true,
            'tank' => [
                'id' => (int) $model->id,
                'qrcode' => (string) ($model->qrcode ?: $model->tank_code),
                'tank_code' => (string) ($model->tank_code ?? ''),
                'tank_name' => (string) ($model->tank_name ?? ''),
                'hospital_id' => (int) ($model->hospital_id ?? 0),
                'hospital_name' => (string) ($model->hospital?->hospital_name ?? ''),
                'location_note' => (string) ($model->location_note ?? ''),
                'routes' => $routes,
                'route_ids' => $model->parentZones->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            ],
        ];

        if ($demoFallback) {
            $payload['demo_fallback'] = true;
        }

        return $payload;
    }

    private function allowsDemoTankFallback(User $user): bool
    {
        if ($this->remoteConfig->isDemoModeEnabled()) {
            return true;
        }

        return $this->remoteConfig->shouldBypassHardwareScanForUser($user)
            || $this->remoteConfig->shouldBypassTankQrForUser($user);
    }

    private function isKnownDemoTankQr(string $qrcode): bool
    {
        return in_array($qrcode, [
            '01-0000003',
            TransactionCollectionMode::BAG_VIRTUAL_QRCODE,
            'BIN-SEED0001',
            'BIN-SEED0002',
            'BIN-SEED0003',
        ], true);
    }

    /**
     * Prefer requested demo QR (create if needed), then hospital-bound, then any, then bag virtual.
     *
     * @return object{id: int, qrcode: string, tank_weight: float|string|null}|null
     */
    private function pickDemoFallbackTank(string $preferredQr = ''): ?object
    {
        if (! SchemaCache::hasTable('tb_tank_qrcde')) {
            return null;
        }

        if ($preferredQr !== '') {
            $ensured = $this->ensureActiveDemoTank($preferredQr);
            if ($ensured !== null) {
                return $ensured;
            }
        }

        $bagQr = TransactionCollectionMode::BAG_VIRTUAL_QRCODE;

        $row = DB::table('tb_tank_qrcde')
            ->where('inactive', 0)
            ->where(function ($q) use ($bagQr) {
                $q->whereNull('qrcode')->orWhere('qrcode', '!=', $bagQr);
            })
            ->whereNotNull('hospital_id')
            ->where('hospital_id', '>', 0)
            ->orderByDesc('id')
            ->first(['id', 'qrcode', 'tank_weight', 'tank_code', 'hospital_id']);

        if ($row !== null) {
            return $row;
        }

        $any = DB::table('tb_tank_qrcde')
            ->where('inactive', 0)
            ->where(function ($q) use ($bagQr) {
                $q->where('qrcode', '!=', $bagQr)->orWhereNull('qrcode');
            })
            ->orderByDesc('id')
            ->first(['id', 'qrcode', 'tank_weight', 'tank_code', 'hospital_id']);

        if ($any !== null) {
            return $any;
        }

        return $this->tanks->ensureActiveVirtualBagTank();
    }

    /**
     * @return object{id: int, qrcode: string, tank_weight: float|string|null}|null
     */
    private function ensureActiveDemoTank(string $qrcode): ?object
    {
        $existing = $this->tanks->findActiveByQrcode($qrcode);
        if ($existing !== null) {
            return $existing;
        }

        if (! SchemaCache::hasTable('tb_tank_qrcde')) {
            return null;
        }

        $now = now();
        $row = DB::table('tb_tank_qrcde')
            ->where(function ($q) use ($qrcode) {
                $q->where('qrcode', $qrcode)->orWhere('tank_code', $qrcode);
            })
            ->first(['id']);

        if ($row !== null) {
            DB::table('tb_tank_qrcde')->where('id', (int) $row->id)->update([
                'inactive' => 0,
                'qrcode' => $qrcode,
                'tank_code' => $qrcode,
                'tank_name' => 'ถังทดสอบ Demo',
                'updated_at' => $now,
            ]);

            return $this->tanks->findActiveByQrcode($qrcode);
        }

        $payload = [
            'inactive' => 0,
            'tank_code' => $qrcode,
            'tank_name' => 'ถังทดสอบ Demo',
            'qrcode' => $qrcode,
            'hospital_id' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if (SchemaCache::hasColumn('tb_tank_qrcde', 'tank_weight')) {
            $payload['tank_weight'] = 12.5;
        }
        if (SchemaCache::hasColumn('tb_tank_qrcde', 'location_note')) {
            $payload['location_note'] = 'Demo Mode';
        }
        if (SchemaCache::hasColumn('tb_tank_qrcde', 'capacity')) {
            $payload['capacity'] = 0;
        }

        try {
            DB::table('tb_tank_qrcde')->insert($payload);
        } catch (\Throwable) {
            return $this->tanks->ensureActiveVirtualBagTank();
        }

        return $this->tanks->findActiveByQrcode($qrcode);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{ok: bool, msg?: string, id?: int}
     */
    public function submit(array $input, int $userId): array
    {
        if (! SchemaCache::hasTable('tb_request_change')) {
            return ['ok' => false, 'msg' => 'ระบบคำขอเปลี่ยนถังยังไม่พร้อม'];
        }

        $rowId = (int) ($input['id'] ?? 0);
        $inactive = (int) ($input['inactive'] ?? 0);

        if ($rowId > 0 && $inactive === 1) {
            return $this->cancel($rowId, $userId);
        }

        $qrcode = trim((string) ($input['qrcode'] ?? ''));
        $dataType = trim((string) ($input['data_type'] ?? ''));
        $dataId = trim((string) ($input['data_id'] ?? ''));
        $dataName = trim((string) ($input['data_name'] ?? ''));
        $note = trim((string) ($input['note'] ?? ''));

        if ($qrcode === '') {
            return ['ok' => false, 'msg' => 'ไม่พบคิวอาร์โค้ด'];
        }

        if (! in_array($dataType, ['hos', 'car', 'fac', 'zon'], true)) {
            return ['ok' => false, 'msg' => 'ประเภทปลายทางไม่ถูกต้อง'];
        }

        if ($dataId === '' || $dataName === '') {
            return ['ok' => false, 'msg' => 'โปรดเลือกปลายทาง'];
        }

        $lookup = $this->lookupTank($qrcode, User::query()->find($userId));
        if (! ($lookup['ok'] ?? false)) {
            return ['ok' => false, 'msg' => $lookup['msg'] ?? 'ไม่พบถัง'];
        }

        /** @var array<string, mixed> $tank */
        $tank = $lookup['tank'];

        $duplicate = TankChangeRequest::query()
            ->where('inactive', 0)
            ->where('status', TankChangeRequest::STATUS_PENDING)
            ->where('qrcode', $tank['qrcode'])
            ->when($rowId > 0, fn ($q) => $q->where('id', '!=', $rowId))
            ->exists();
        if ($duplicate) {
            return ['ok' => false, 'msg' => 'มีคำขอรออนุมัติสำหรับถังนี้แล้ว'];
        }

        $payload = [
            'inactive' => 0,
            'status' => TankChangeRequest::STATUS_PENDING,
            'user_id' => $userId,
            'data_id' => $dataId,
            'data_type' => $dataType,
            'data_name' => $dataName,
            'qrcode' => (string) $tank['qrcode'],
            'note' => $note !== '' ? mb_substr($note, 0, 500) : null,
            'from_hospital_id' => ((int) $tank['hospital_id']) > 0 ? (int) $tank['hospital_id'] : null,
            'from_snapshot' => $tank,
            'reject_reason' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'update_by' => $userId,
        ];

        if ($rowId > 0) {
            $existing = TankChangeRequest::query()->find($rowId);
            if ($existing === null || (int) $existing->user_id !== $userId) {
                return ['ok' => false, 'msg' => 'ไม่พบคำขอ'];
            }
            if (! $existing->isPending()) {
                return ['ok' => false, 'msg' => 'คำขอนี้ดำเนินการแล้ว'];
            }
            $existing->fill($payload);
            $existing->save();

            return ['ok' => true, 'id' => (int) $existing->id];
        }

        $created = TankChangeRequest::query()->create($payload);

        return ['ok' => true, 'id' => (int) $created->id];
    }

    /**
     * @return array{ok: bool, msg?: string, id?: int}
     */
    public function cancel(int $rowId, int $userId): array
    {
        $row = TankChangeRequest::query()->find($rowId);
        if ($row === null || (int) $row->user_id !== $userId) {
            return ['ok' => false, 'msg' => 'ไม่พบคำขอ'];
        }
        if (! $row->isPending()) {
            return ['ok' => false, 'msg' => 'ยกเลิกได้เฉพาะคำขอที่รออนุมัติ'];
        }

        $row->update([
            'inactive' => 1,
            'status' => TankChangeRequest::STATUS_CANCELLED,
            'update_by' => $userId,
        ]);

        return ['ok' => true, 'id' => $rowId];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listForUser(int $userId, bool $includeClosed = true): array
    {
        $query = TankChangeRequest::query()
            ->where('user_id', $userId)
            ->orderByDesc('id');

        if (! $includeClosed) {
            $query->where('inactive', 0)->where('status', TankChangeRequest::STATUS_PENDING);
        } else {
            $query->where(function ($q) {
                $q->where('inactive', 0)
                    ->orWhereIn('status', [
                        TankChangeRequest::STATUS_APPROVED,
                        TankChangeRequest::STATUS_REJECTED,
                        TankChangeRequest::STATUS_CANCELLED,
                    ]);
            });
        }

        return $query->limit(100)->get()->map(fn (TankChangeRequest $row) => $this->toMobileRow($row))->all();
    }

    /**
     * @return Collection<int, TankChangeRequest>
     */
    public function adminList(?string $status = 'pending', int $limit = 100): Collection
    {
        $query = TankChangeRequest::query()
            ->with([
                'requester:id,full_name,uname,user_code',
                'reviewer:id,full_name,uname',
                'fromHospital:id,hospital_name',
            ])
            ->orderByDesc('id')
            ->limit($limit);

        if ($status === 'pending' || $status === null || $status === '') {
            $query->where('inactive', 0)->where('status', TankChangeRequest::STATUS_PENDING);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        return $query->get();
    }

    public function pendingCount(): int
    {
        return once(function () {
            if (! SchemaCache::hasTable('tb_request_change')) {
                return 0;
            }

            return TankChangeRequest::query()
                ->where('inactive', 0)
                ->where('status', TankChangeRequest::STATUS_PENDING)
                ->count();
        });
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function approve(int $id, int $reviewerId): array
    {
        return DB::transaction(function () use ($id, $reviewerId) {
            $row = TankChangeRequest::query()->lockForUpdate()->find($id);
            if ($row === null) {
                return ['ok' => false, 'message' => 'ไม่พบคำขอ'];
            }
            if (! $row->isPending()) {
                return ['ok' => false, 'message' => 'คำขอนี้ดำเนินการแล้ว'];
            }

            $tank = TankQrcode::query()
                ->with('parentZones:id')
                ->where('inactive', 0)
                ->where(function ($q) use ($row) {
                    $q->where('qrcode', $row->qrcode)->orWhere('tank_code', $row->qrcode);
                })
                ->first();

            if ($tank === null) {
                return ['ok' => false, 'message' => 'ไม่พบถัง #'.$row->qrcode];
            }

            $before = [
                'hospital_id' => (int) ($tank->hospital_id ?? 0),
                'location_note' => (string) ($tank->location_note ?? ''),
                'route_ids' => $tank->parentZones->pluck('id')->map(fn ($zid) => (int) $zid)->values()->all(),
            ];

            $this->applyToTank($tank, $row);

            $tank->refresh();
            $tank->load('parentZones:id');

            $after = [
                'hospital_id' => (int) ($tank->hospital_id ?? 0),
                'location_note' => (string) ($tank->location_note ?? ''),
                'route_ids' => $tank->parentZones->pluck('id')->map(fn ($zid) => (int) $zid)->values()->all(),
            ];

            $row->update([
                'status' => TankChangeRequest::STATUS_APPROVED,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'update_by' => $reviewerId,
                'reject_reason' => null,
            ]);

            AuditLog::logActivity(
                'tank_change_approve',
                'อนุมัติคำขอเปลี่ยนข้อมูลถัง #'.$row->qrcode,
                [
                    'request_id' => $row->id,
                    'qrcode' => $row->qrcode,
                    'data_type' => $row->data_type,
                    'data_id' => $row->data_id,
                    'data_name' => $row->data_name,
                    'before' => $before,
                    'after' => $after,
                ],
                $tank,
                $reviewerId,
            );

            return ['ok' => true, 'message' => 'อนุมัติและอัปเดตข้อมูลถังแล้ว'];
        });
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function reject(int $id, int $reviewerId, ?string $reason = null): array
    {
        $row = TankChangeRequest::query()->find($id);
        if ($row === null) {
            return ['ok' => false, 'message' => 'ไม่พบคำขอ'];
        }
        if (! $row->isPending()) {
            return ['ok' => false, 'message' => 'คำขอนี้ดำเนินการแล้ว'];
        }

        $reason = trim((string) $reason);
        $row->update([
            'status' => TankChangeRequest::STATUS_REJECTED,
            'reviewed_by' => $reviewerId,
            'reviewed_at' => now(),
            'update_by' => $reviewerId,
            'reject_reason' => $reason !== '' ? mb_substr($reason, 0, 500) : null,
        ]);

        AuditLog::logActivity(
            'tank_change_reject',
            'ปฏิเสธคำขอเปลี่ยนข้อมูลถัง #'.$row->qrcode,
            [
                'request_id' => $row->id,
                'qrcode' => $row->qrcode,
                'reject_reason' => $row->reject_reason,
            ],
            null,
            $reviewerId,
        );

        return ['ok' => true, 'message' => 'ปฏิเสธคำขอแล้ว'];
    }

    private function applyToTank(TankQrcode $tank, TankChangeRequest $row): void
    {
        $type = (string) $row->data_type;
        $destId = (int) $row->data_id;
        $destName = (string) $row->data_name;

        if ($type === 'hos') {
            if ($destId <= 0 || ! Hospital::query()->whereKey($destId)->where('inactive', 0)->exists()) {
                throw new \RuntimeException('ไม่พบโรงพยาบาลปลายทาง');
            }
            $tank->hospital_id = $destId;
            $tank->location_note = null;
            $tank->update_by = (int) ($row->reviewed_by ?? $row->update_by ?? 0) ?: null;
            $tank->save();

            return;
        }

        if ($type === 'zon') {
            if ($destId <= 0) {
                throw new \RuntimeException('ไม่พบสายปลายทาง');
            }
            $tank->parentZones()->sync([$destId]);
            $tank->location_note = 'สาย '.$destName;
            $tank->update_by = (int) ($row->reviewed_by ?? $row->update_by ?? 0) ?: null;
            $tank->save();

            return;
        }

        // car / fac — temporary location note + detach from previous hospital.
        $prefix = $type === 'car' ? 'ทะเบียนรถ' : 'ศูนย์';
        $tank->hospital_id = null;
        $tank->location_note = trim($prefix.' '.$destName);
        $tank->update_by = (int) ($row->reviewed_by ?? $row->update_by ?? 0) ?: null;
        $tank->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function toMobileRow(TankChangeRequest $row): array
    {
        return [
            'id' => (string) $row->id,
            'data_id' => (string) ($row->data_id ?? ''),
            'data_type' => (string) ($row->data_type ?? ''),
            'data_name' => (string) ($row->data_name ?? ''),
            'qrcode' => (string) ($row->qrcode ?? ''),
            'status' => (string) ($row->status ?? TankChangeRequest::STATUS_PENDING),
            'status_label' => $row->statusLabel(),
            'note' => (string) ($row->note ?? ''),
            'reject_reason' => (string) ($row->reject_reason ?? ''),
            'from_hospital_name' => (string) (($row->from_snapshot['hospital_name'] ?? null) ?: ''),
            'created_at' => optional($row->created_at)?->timezone(config('app.timezone'))->format('d/m/Y H:i'),
            'reviewed_at' => optional($row->reviewed_at)?->timezone(config('app.timezone'))->format('d/m/Y H:i'),
        ];
    }
}
