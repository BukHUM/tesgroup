<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Car;
use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WasteType;
use App\Support\AuditLogRecorder;
use App\Support\SchemaCache;
use Carbon\Carbon;

class TransactionEditHistoryService
{
    /** @var list<string> */
    private const IGNORED_FIELDS = [
        'updated_at',
        'created_at',
        'update_by',
        'updated_by',
        'edit_by',
        'request_edit_by',
        'approve_edit_by',
        'id',
    ];

    /** @var array<string, string> */
    private const FIELD_LABELS = [
        'doc_date' => 'วันที่เอกสาร',
        'ref_no' => 'รหัสรายการ',
        'hospital_id' => 'โรงพยาบาล',
        'route_parent_zone_id' => 'สายงาน',
        'factory_id' => 'โรงกำจัด',
        'driver_id' => 'คนขับ',
        'car_id' => 'ทะเบียนรถ',
        'waste_type_id' => 'ประเภทขยะ',
        'time_in' => 'เวลาเข้า (แผน)',
        'time_out' => 'เวลาออก (แผน)',
        'tankcar' => 'การขนย้ายถัง',
        'qty' => 'จำนวน',
        'note' => 'หมายเหตุ',
        'recurrence_overridden' => 'ปรับเฉพาะรายการ (ชุดล่วงหน้า)',
        'plan_id' => 'รหัสแผนงาน',
        'plan_group' => 'กลุ่มแผนงาน',
        'contract_id' => 'รหัสสัญญา',
        'tn_contract_id' => 'รหัสสัญญา TN',
        'inactive' => 'สถานะยกเลิก',
    ];

    /** @var array<string, string> */
    private const ACTION_LABELS = [
        'create' => 'สร้างรายการ',
        'update' => 'แก้ไขรายการ',
        'transaction_edit' => 'แก้ไขรายการ',
        'complete_edit' => 'แก้ไขรายการ (อนุมัติแล้ว)',
        'request_edit' => 'ขออนุมัติแก้ไข',
        'approve_edit' => 'อนุมัติการแก้ไข',
        'factory_cargo_edit' => 'แก้ไขน้ำหนักที่โรงกำจัด',
        'collection_weight_edit' => 'แก้ไขน้ำหนักเก็บขน',
        'factory_weight_edit_request' => 'ขอแก้ไขน้ำหนักที่โรงกำจัด',
        'factory_visit_reopen_for_edit' => 'เปิดแก้ไขหลังอนุมัติรับมอบ',
        'factory_visit_approve' => 'อนุมัติรับมอบที่โรงกำจัด',
        'transaction_detail_create' => 'เพิ่มรายละเอียด',
        'transaction_detail_update' => 'แก้ไขรายละเอียด',
        'transaction_detail_delete' => 'ลบรายละเอียด',
        'backlog_resolve_cancel' => 'ยกเลิกงานค้าง',
        'backlog_resolve_merge' => 'รวม/เลื่อนงานค้าง',
    ];

    /**
     * @return array{sum_tank: float, sum_waste: float, sum_gross: float}
     */
    public function sumDetailWeights(Transaction $transaction): array
    {
        $transaction->loadMissing('details');
        $details = $transaction->details
            ->where('inactive', 0)
            ->filter(static fn ($d) => blank($d->delete_at ?? null));

        return [
            'sum_tank' => round((float) $details->sum('tank_weight'), 2),
            'sum_waste' => round((float) $details->sum('waste_weight'), 2),
            'sum_gross' => round((float) $details->sum('tank_waste_weight'), 2),
        ];
    }

    /**
     * @return array{sum_tank: float, sum_waste: float, sum_gross: float}
     */
    public function sumDetailWeightsFromRows(iterable $rows): array
    {
        $sumTank = 0.0;
        $sumWaste = 0.0;
        $sumGross = 0.0;
        foreach ($rows as $row) {
            $inactive = is_array($row)
                ? (int) ($row['inactive'] ?? 0)
                : (int) ($row->inactive ?? 0);
            if ($inactive !== 0) {
                continue;
            }
            $deleteAt = is_array($row)
                ? ($row['delete_at'] ?? null)
                : ($row->delete_at ?? null);
            if (! blank($deleteAt)) {
                continue;
            }
            $tank = is_array($row)
                ? (float) ($row['tank_weight'] ?? 0)
                : (float) ($row->tank_weight ?? 0);
            $waste = is_array($row)
                ? (float) ($row['waste_weight'] ?? 0)
                : (float) ($row->waste_weight ?? 0);
            $gross = is_array($row)
                ? (float) ($row['tank_waste_weight'] ?? ($tank + $waste))
                : (float) ($row->tank_waste_weight ?? ($tank + $waste));
            $sumTank += $tank;
            $sumWaste += $waste;
            $sumGross += $gross;
        }

        return [
            'sum_tank' => round($sumTank, 2),
            'sum_waste' => round($sumWaste, 2),
            'sum_gross' => round($sumGross, 2),
        ];
    }

    /**
     * @return array{attributes: array<string, mixed>, personnel: array{driver_id: ?int, workers: array<int, int>}}
     */
    public function captureState(Transaction $transaction): array
    {
        $transaction->refresh();

        $attributes = [];
        foreach (array_keys(self::FIELD_LABELS) as $field) {
            $attributes[$field] = $transaction->getAttribute($field);
        }

        $workers = [];
        foreach (range(1, 5) as $seq) {
            $workerId = $transaction->resolvedWorkerId($seq);
            if ($workerId !== null && $workerId > 0) {
                $workers[$seq] = (int) $workerId;
            }
        }

        return [
            'attributes' => $attributes,
            'personnel' => [
                'driver_id' => $transaction->resolvedDriverId(),
                'workers' => $workers,
            ],
        ];
    }

    /**
     * @param  array{attributes: array<string, mixed>, personnel: array{driver_id: ?int, workers: array<int, int>}}  $before
     */
    public function recordChange(array $before, Transaction $after, int $userId, string $scope = 'single'): void
    {
        if (! AuditLogRecorder::canRecordHttp()) {
            return;
        }

        $afterState = $this->captureState($after);
        $rawChanges = $this->diffStates($before, $afterState);
        if ($rawChanges === []) {
            return;
        }

        $formattedChanges = $this->formatChanges($rawChanges);
        $summary = $this->buildSummary($formattedChanges);

        AuditLog::logActivity(
            'transaction_edit',
            'แก้ไขรายการขนส่ง #'.$after->getKey(),
            [
                'changes' => $formattedChanges,
                'summary' => $summary,
                'scope' => $scope,
            ],
            $after,
            $userId,
        );
    }

    /**
     * บันทึกการแก้ไขน้ำหนัก — ผูกกับรายการ Transaction เพื่อแสดงในประวัติหลังบ้าน
     *
     * @param  array{sum_tank: float, sum_waste: float, sum_gross: float}  $before
     * @param  array{sum_tank: float, sum_waste: float, sum_gross: float}  $after
     * @param  list<array{field?: string, label: string, from: string, to: string}>  $extraChanges
     */
    public function recordWeightEdit(
        Transaction $transaction,
        array $before,
        array $after,
        int $userId,
        string $action = 'collection_weight_edit',
        ?string $description = null,
        ?int $visitId = null,
        array $extraChanges = [],
        bool $skipIfUnchanged = true,
    ): void {
        if (! AuditLogRecorder::isEnabled() || ! SchemaCache::hasTable('tb_audit_logs')) {
            return;
        }

        $changes = $this->buildWeightChanges($before, $after, $extraChanges);

        if ($changes === [] && $skipIfUnchanged) {
            return;
        }

        if ($changes === []) {
            $changes[] = [
                'field' => 'cargo_weights',
                'label' => 'น้ำหนักบรรทุก',
                'from' => $this->formatKg((float) ($before['sum_gross'] ?? 0)),
                'to' => $this->formatKg((float) ($after['sum_gross'] ?? 0)),
            ];
        }

        $actionLabel = self::ACTION_LABELS[$action] ?? 'แก้ไขน้ำหนัก';
        AuditLog::logActivity(
            $action,
            $description ?? ($actionLabel.' #'.$transaction->getKey()),
            [
                'changes' => $changes,
                'summary' => $this->buildSummary($changes),
                'visit_id' => $visitId,
                'before' => $before,
                'after' => $after,
            ],
            $transaction,
            $userId,
        );
    }

    /**
     * บันทึกการแก้ไขน้ำหนักบรรทุกที่โรงกำจัด — ผูกกับรายการ Transaction เพื่อแสดงในประวัติหลังบ้าน
     *
     * @param  array{sum_tank: float, sum_waste: float, sum_gross: float}  $before
     * @param  array{sum_tank: float, sum_waste: float, sum_gross: float}  $after
     * @param  list<array{label: string, from: string, to: string}>  $extraChanges
     */
    public function recordFactoryCargoEdit(
        Transaction $transaction,
        array $before,
        array $after,
        int $userId,
        ?int $visitId = null,
        array $extraChanges = [],
    ): void {
        $this->recordWeightEdit(
            $transaction,
            $before,
            $after,
            $userId,
            action: 'factory_cargo_edit',
            description: 'แก้ไขน้ำหนักที่โรงกำจัด #'.$transaction->getKey(),
            visitId: $visitId,
            extraChanges: $extraChanges,
            skipIfUnchanged: false,
        );
    }

    public function recordFactoryVisitApprove(
        Transaction $transaction,
        int $userId,
        ?int $visitId = null,
    ): void {
        if (! AuditLogRecorder::isEnabled() || ! SchemaCache::hasTable('tb_audit_logs')) {
            return;
        }

        AuditLog::logActivity(
            'factory_visit_approve',
            'อนุมัติรับมอบที่โรงกำจัด #'.$transaction->getKey(),
            [
                'changes' => [],
                'summary' => 'อนุมัติรับมอบที่โรงกำจัด',
                'visit_id' => $visitId,
            ],
            $transaction,
            $userId,
        );
    }

    public function recordRequestEdit(
        Transaction $transaction,
        string $reason,
        int $userId,
    ): void {
        if (! AuditLogRecorder::isEnabled() || ! SchemaCache::hasTable('tb_audit_logs')) {
            return;
        }

        AuditLog::logActivity(
            'request_edit',
            'ขออนุมัติแก้ไข #'.$transaction->getKey(),
            [
                'changes' => [],
                'summary' => 'ขออนุมัติแก้ไขรายการ',
                'reason' => $reason,
            ],
            $transaction,
            $userId,
        );
    }

    public function recordApproveEdit(
        Transaction $transaction,
        int $userId,
        ?string $approveNote = null,
    ): void {
        if (! AuditLogRecorder::isEnabled() || ! SchemaCache::hasTable('tb_audit_logs')) {
            return;
        }

        $meta = [
            'changes' => [],
            'summary' => 'อนุมัติการแก้ไขรายการ',
        ];
        if ($approveNote !== null && $approveNote !== '') {
            $meta['approve_note'] = $approveNote;
            $meta['reason'] = $approveNote;
        }

        AuditLog::logActivity(
            'approve_edit',
            'อนุมัติการแก้ไข #'.$transaction->getKey(),
            $meta,
            $transaction,
            $userId,
        );
    }

    /**
     * @param  array{sum_tank: float, sum_waste: float, sum_gross: float}  $before
     * @param  array{sum_tank: float, sum_waste: float, sum_gross: float}  $after
     * @param  list<array{field?: string, label?: string, from?: string, to?: string}>  $extraChanges
     * @return list<array{field: string, label: string, from: string, to: string}>
     */
    private function buildWeightChanges(array $before, array $after, array $extraChanges = []): array
    {
        $changes = [];
        foreach ([
            'sum_gross' => 'น้ำหนักรวม (ขยะ+ถัง)',
            'sum_waste' => 'น้ำหนักขยะ',
            'sum_tank' => 'น้ำหนักถัง',
        ] as $key => $label) {
            $from = round((float) ($before[$key] ?? 0), 2);
            $to = round((float) ($after[$key] ?? 0), 2);
            if (abs($from - $to) < 0.001) {
                continue;
            }
            $changes[] = [
                'field' => $key,
                'label' => $label,
                'from' => $this->formatKg($from),
                'to' => $this->formatKg($to),
            ];
        }

        foreach ($extraChanges as $extra) {
            if (! is_array($extra)) {
                continue;
            }
            $changes[] = [
                'field' => (string) ($extra['field'] ?? 'detail'),
                'label' => (string) ($extra['label'] ?? 'รายละเอียด'),
                'from' => (string) ($extra['from'] ?? '—'),
                'to' => (string) ($extra['to'] ?? '—'),
            ];
        }

        return $changes;
    }

    public function recordFactoryWeightEditRequest(
        Transaction $transaction,
        string $reason,
        int $userId,
        ?int $visitId = null,
    ): void {
        if (! AuditLogRecorder::isEnabled() || ! SchemaCache::hasTable('tb_audit_logs')) {
            return;
        }

        AuditLog::logActivity(
            'factory_weight_edit_request',
            'ขอแก้ไขน้ำหนักที่โรงกำจัด #'.$transaction->getKey(),
            [
                'changes' => [],
                'summary' => 'ขอ Super Admin เปิดแก้ไขน้ำหนัก',
                'reason' => $reason,
                'visit_id' => $visitId,
            ],
            $transaction,
            $userId,
        );
    }

    public function recordFactoryReopenForEdit(
        Transaction $transaction,
        int $userId,
        ?int $visitId = null,
    ): void {
        if (! AuditLogRecorder::isEnabled() || ! SchemaCache::hasTable('tb_audit_logs')) {
            return;
        }

        AuditLog::logActivity(
            'factory_visit_reopen_for_edit',
            'เปิดแก้ไขหลังอนุมัติรับมอบ #'.$transaction->getKey(),
            [
                'changes' => [],
                'summary' => 'Super Admin เปิดแก้ไข — รายการกลับเป็นรออนุมัติ',
                'visit_id' => $visitId,
            ],
            $transaction,
            $userId,
        );
    }

    private function formatKg(float $kg): string
    {
        $formatted = rtrim(rtrim(number_format($kg, 2, '.', ''), '0'), '.');

        return $formatted.' กก.';
    }

    /**
     * @return list<array{
     *   action: string,
     *   action_label: string,
     *   editor_name: string,
     *   edited_at: string,
     *   summary: ?string,
     *   changes: list<array{field: string, label: string, from: string, to: string}>,
     *   note: ?string
     * }>
     */
    public function eventsForTransaction(int $transactionId, int $limit = 80): array
    {
        if ($transactionId <= 0 || ! SchemaCache::hasTable('tb_audit_logs')) {
            return [];
        }

        $logs = AuditLog::query()
            ->where('model_type', 'Transaction')
            ->where('model_id', $transactionId)
            ->whereIn('action', array_keys(self::ACTION_LABELS))
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        if ($logs->isEmpty()) {
            return [];
        }

        /** @var \Illuminate\Support\Collection<int, AuditLog> $logs */

        $editorIds = $logs->pluck('user_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
        $rawChangesByLog = $logs
            ->map(fn (AuditLog $log) => $this->rawChangesForLog($log))
            ->all();
        $valueResolver = $this->buildValueResolverFromMany($rawChangesByLog, $editorIds);
        $userNames = $this->resolveUserNames($editorIds, $valueResolver);

        $events = [];
        foreach ($logs as $log) {
            if (! $log instanceof AuditLog) {
                continue;
            }
            $event = $this->formatLog($log, $userNames, $valueResolver);
            if ($event !== null) {
                $events[] = $event;
            }
        }

        return $events;
    }

    /**
     * @param  array<int, string>  $userNames
     * @param  array<string, array<int|string, string>>  $valueResolver
     * @return array<string, mixed>|null
     */
    private function formatLog(AuditLog $log, array $userNames, array $valueResolver): ?array
    {
        $editorName = $userNames[(int) ($log->user_id ?? 0)] ?? 'ระบบ';
        $editedAt = Carbon::parse($log->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i');

        if (in_array($log->action, ['transaction_edit', 'factory_cargo_edit', 'collection_weight_edit'], true)
            && is_array($log->new_values)) {
            $changes = $log->new_values['changes'] ?? [];
            $note = null;
            if (isset($log->new_values['reason']) && is_string($log->new_values['reason']) && $log->new_values['reason'] !== '') {
                $note = $log->new_values['reason'];
            }

            if ($changes === [] && $note === null && empty($log->new_values['summary'])) {
                return null;
            }

            return [
                'action' => $log->action,
                'action_label' => self::ACTION_LABELS[$log->action] ?? $log->action,
                'editor_name' => $editorName,
                'edited_at' => $editedAt,
                'summary' => $log->new_values['summary'] ?? ($changes !== [] ? $this->buildSummary($changes) : null),
                'changes' => is_array($changes) ? $changes : [],
                'note' => $note,
            ];
        }

        if (in_array($log->action, [
            'factory_weight_edit_request',
            'factory_visit_reopen_for_edit',
            'factory_visit_approve',
            'request_edit',
            'approve_edit',
        ], true)) {
            $meta = is_array($log->new_values) ? $log->new_values : [];
            $note = null;
            if (isset($meta['reason']) && is_string($meta['reason']) && $meta['reason'] !== '') {
                $note = $meta['reason'];
            } elseif (isset($meta['approve_note']) && is_string($meta['approve_note']) && $meta['approve_note'] !== '') {
                $note = $meta['approve_note'];
            }

            return [
                'action' => $log->action,
                'action_label' => self::ACTION_LABELS[$log->action] ?? ($log->description ?: $log->action),
                'editor_name' => $editorName,
                'edited_at' => $editedAt,
                'summary' => is_string($meta['summary'] ?? null) ? $meta['summary'] : null,
                'changes' => is_array($meta['changes'] ?? null) ? $meta['changes'] : [],
                'note' => $note,
            ];
        }

        if ($log->action === 'create') {
            $newAttrs = $this->extractAttributes($log->new_values);
            $changes = $this->buildCreateChanges($newAttrs, $valueResolver);

            return [
                'action' => $log->action,
                'action_label' => self::ACTION_LABELS['create'],
                'editor_name' => $editorName,
                'edited_at' => $editedAt,
                'summary' => $this->buildSummary($changes),
                'changes' => $changes,
                'note' => null,
            ];
        }

        $oldAttrs = $this->extractAttributes($log->old_values);
        $newAttrs = $this->extractAttributes($log->new_values);
        $rawChanges = $log->action === 'update'
            ? $this->diffAttributes($oldAttrs, $newAttrs)
            : [];

        $meta = is_array($log->new_values) && ! isset($log->new_values['attributes'])
            ? $log->new_values
            : [];

        $note = null;
        if (isset($meta['reason']) && is_string($meta['reason']) && $meta['reason'] !== '') {
            $note = $meta['reason'];
        } elseif (isset($meta['approve_note']) && is_string($meta['approve_note']) && $meta['approve_note'] !== '') {
            $note = $meta['approve_note'];
        }

        if ($rawChanges === [] && $log->action === 'update') {
            return null;
        }

        $formattedChanges = $this->formatChanges($rawChanges, $valueResolver);
        if ($formattedChanges === [] && $note === null) {
            return null;
        }

        return [
            'action' => $log->action,
            'action_label' => self::ACTION_LABELS[$log->action] ?? ($log->description ?: $log->action),
            'editor_name' => $editorName,
            'edited_at' => $editedAt,
            'summary' => $formattedChanges !== [] ? $this->buildSummary($formattedChanges) : null,
            'changes' => $formattedChanges,
            'note' => $note,
        ];
    }

    /**
     * @param  array{attributes: array<string, mixed>, personnel: array{driver_id: ?int, workers: array<int, int>}}  $before
     * @param  array{attributes: array<string, mixed>, personnel: array{driver_id: ?int, workers: array<int, int>}}  $after
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    private function diffStates(array $before, array $after): array
    {
        $changes = $this->diffAttributes($before['attributes'], $after['attributes']);

        if ((int) ($before['personnel']['driver_id'] ?? 0) !== (int) ($after['personnel']['driver_id'] ?? 0)) {
            $changes['driver_id'] = [
                $before['personnel']['driver_id'] ?? null,
                $after['personnel']['driver_id'] ?? null,
            ];
        }

        $beforeWorkers = $before['personnel']['workers'] ?? [];
        $afterWorkers = $after['personnel']['workers'] ?? [];
        foreach (range(1, 5) as $seq) {
            $old = $beforeWorkers[$seq] ?? null;
            $new = $afterWorkers[$seq] ?? null;
            if ($this->valuesEqual($old, $new)) {
                continue;
            }
            $changes['worker_'.$seq] = [$old, $new];
        }

        return $changes;
    }

    /**
     * @param  array<string, array{0: mixed, 1: mixed}>  $rawChanges
     * @param  array<string, array<int|string, string>>|null  $resolver
     * @return list<array{field: string, label: string, from: string, to: string}>
     */
    private function formatChanges(array $rawChanges, ?array $resolver = null): array
    {
        $resolver ??= $this->buildValueResolver($rawChanges);
        $formatted = [];

        foreach ($rawChanges as $field => [$from, $to]) {
            if (str_starts_with($field, 'worker_')) {
                $seq = (int) substr($field, 7);
                $label = 'พนักงานเก็บขน ('.$seq.')';
                $formatted[] = [
                    'field' => $field,
                    'label' => $label,
                    'from' => $this->formatValue('driver_id', $from, $resolver),
                    'to' => $this->formatValue('driver_id', $to, $resolver),
                ];

                continue;
            }

            $formatted[] = [
                'field' => $field,
                'label' => self::FIELD_LABELS[$field] ?? $field,
                'from' => $this->formatValue($field, $from, $resolver),
                'to' => $this->formatValue($field, $to, $resolver),
            ];
        }

        return $formatted;
    }

    /**
     * @param  list<array{label: string, from: string, to: string}>  $changes
     */
    public function buildSummary(array $changes): string
    {
        $parts = [];
        foreach ($changes as $change) {
            $parts[] = $change['label'].' จาก '.$change['from'].' เป็น '.$change['to'];
        }

        return implode('; ', $parts);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function buildCreateSummary(array $attributes): string
    {
        $changes = $this->buildCreateChanges($attributes);
        if ($changes === []) {
            return 'สร้างรายการใหม่';
        }

        return 'สร้างรายการ: '.$this->buildSummary($changes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, array<int|string, string>>|null  $resolver
     * @return list<array{field: string, label: string, from: string, to: string}>
     */
    private function buildCreateChanges(array $attributes, ?array $resolver = null): array
    {
        $keys = ['doc_date', 'time_in', 'time_out', 'driver_id', 'hospital_id', 'factory_id', 'waste_type_id'];
        $raw = [];
        foreach ($keys as $field) {
            if (! array_key_exists($field, $attributes)) {
                continue;
            }
            $value = $attributes[$field];
            if ($value === null || $value === '') {
                continue;
            }
            $raw[$field] = [null, $value];
        }

        return $this->formatChanges($raw, $resolver);
    }

    /**
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    private function rawChangesForLog(AuditLog $log): array
    {
        if ($log->action === 'transaction_edit') {
            return [];
        }

        if ($log->action === 'create') {
            $attributes = $this->extractAttributes($log->new_values);
            $keys = ['doc_date', 'time_in', 'time_out', 'driver_id', 'hospital_id', 'factory_id', 'waste_type_id'];
            $raw = [];
            foreach ($keys as $field) {
                if (! array_key_exists($field, $attributes)) {
                    continue;
                }
                $value = $attributes[$field];
                if ($value === null || $value === '') {
                    continue;
                }
                $raw[$field] = [null, $value];
            }

            return $raw;
        }

        if ($log->action === 'update') {
            return $this->diffAttributes(
                $this->extractAttributes($log->old_values),
                $this->extractAttributes($log->new_values),
            );
        }

        return [];
    }

    /**
     * @param  list<array<string, array{0: mixed, 1: mixed}>>  $changeSets
     * @param  list<int>  $extraUserIds
     * @return array<string, array<int|string, string>>
     */
    private function buildValueResolverFromMany(array $changeSets, array $extraUserIds = []): array
    {
        $userIds = [];
        $hospitalIds = [];
        $factoryIds = [];
        $routeIds = [];
        $carIds = [];
        $wasteTypeIds = [];

        foreach ($changeSets as $changes) {
            foreach ($changes as $field => [$from, $to]) {
                foreach ([$from, $to] as $value) {
                    $id = (int) $value;
                    if ($id <= 0) {
                        continue;
                    }

                    if ($field === 'driver_id' || str_starts_with($field, 'worker_')) {
                        $userIds[] = $id;

                        continue;
                    }

                    match ($field) {
                        'hospital_id' => $hospitalIds[] = $id,
                        'factory_id' => $factoryIds[] = $id,
                        'route_parent_zone_id' => $routeIds[] = $id,
                        'car_id' => $carIds[] = $id,
                        'waste_type_id' => $wasteTypeIds[] = $id,
                        default => null,
                    };
                }
            }
        }

        return $this->queryValueResolver(
            array_merge($userIds, $extraUserIds),
            $hospitalIds,
            $factoryIds,
            $routeIds,
            $carIds,
            $wasteTypeIds,
        );
    }

    /**
     * @param  list<int>  $userIds
     * @param  array<string, array<int|string, string>>  $valueResolver
     * @return array<int, string>
     */
    private function resolveUserNames(array $userIds, array $valueResolver): array
    {
        $names = [];
        $missing = [];

        foreach (array_unique($userIds) as $id) {
            $id = (int) $id;
            if ($id <= 0) {
                continue;
            }

            $resolved = $valueResolver['users'][$id] ?? null;
            if ($resolved !== null && $resolved !== '') {
                $names[$id] = (string) $resolved;

                continue;
            }

            $missing[] = $id;
        }

        if ($missing === []) {
            return $names;
        }

        $loaded = User::query()
            ->whereIn('id', $missing)
            ->get(['id', 'full_name', 'uname'])
            ->mapWithKeys(fn (User $user) => [(int) $user->id => $this->userDisplayName($user)])
            ->all();

        return $names + $loaded;
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return array<string, mixed>
     */
    private function extractAttributes(?array $payload): array
    {
        if (! is_array($payload)) {
            return [];
        }

        $attrs = $payload['attributes'] ?? $payload;

        return is_array($attrs) ? $attrs : [];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    private function diffAttributes(array $before, array $after): array
    {
        $keys = array_unique(array_merge(array_keys($before), array_keys($after)));
        $changes = [];

        foreach ($keys as $field) {
            if (in_array($field, self::IGNORED_FIELDS, true)) {
                continue;
            }

            if (! array_key_exists($field, self::FIELD_LABELS) && ! str_starts_with($field, 'worker_')) {
                continue;
            }

            $old = $before[$field] ?? null;
            $new = $after[$field] ?? null;

            if ($this->valuesEqual($old, $new)) {
                continue;
            }

            $changes[$field] = [$old, $new];
        }

        return $changes;
    }

    private function valuesEqual(mixed $left, mixed $right): bool
    {
        if ($left === $right) {
            return true;
        }

        if (($left === null || $left === '') && ($right === null || $right === '')) {
            return true;
        }

        if ($this->normalizeComparable($left) === $this->normalizeComparable($right)) {
            return true;
        }

        return (string) $left === (string) $right;
    }

    private function normalizeComparable(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        $raw = trim((string) $value);
        if (preg_match('/^\d{6}$/', $raw)) {
            return substr($raw, 0, 2).':'.substr($raw, 2, 2);
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $raw)) {
            try {
                return Carbon::parse($raw)->toDateString();
            } catch (\Throwable) {
                return $raw;
            }
        }

        return $raw;
    }

    /**
     * @param  array<string, array{0: mixed, 1: mixed}>  $changes
     * @return array<string, array<int|string, string>>
     */
    private function buildValueResolver(array $changes): array
    {
        $userIds = [];
        $hospitalIds = [];
        $factoryIds = [];
        $routeIds = [];
        $carIds = [];
        $wasteTypeIds = [];

        foreach ($changes as $field => [$from, $to]) {
            foreach ([$from, $to] as $value) {
                $id = (int) $value;
                if ($id <= 0) {
                    continue;
                }

                if ($field === 'driver_id' || str_starts_with($field, 'worker_')) {
                    $userIds[] = $id;

                    continue;
                }

                match ($field) {
                    'hospital_id' => $hospitalIds[] = $id,
                    'factory_id' => $factoryIds[] = $id,
                    'route_parent_zone_id' => $routeIds[] = $id,
                    'car_id' => $carIds[] = $id,
                    'waste_type_id' => $wasteTypeIds[] = $id,
                    default => null,
                };
            }
        }

        return $this->queryValueResolver(
            $userIds,
            $hospitalIds,
            $factoryIds,
            $routeIds,
            $carIds,
            $wasteTypeIds,
        );
    }

    /**
     * @param  list<int>  $userIds
     * @param  list<int>  $hospitalIds
     * @param  list<int>  $factoryIds
     * @param  list<int>  $routeIds
     * @param  list<int>  $carIds
     * @param  list<int>  $wasteTypeIds
     * @return array<string, array<int|string, string>>
     */
    private function queryValueResolver(
        array $userIds,
        array $hospitalIds,
        array $factoryIds,
        array $routeIds,
        array $carIds,
        array $wasteTypeIds,
    ): array {
        $resolver = [
            'users' => [],
            'hospitals' => [],
            'factories' => [],
            'routes' => [],
            'cars' => [],
            'waste_types' => [],
        ];

        if ($userIds !== []) {
            $resolver['users'] = User::query()
                ->whereIn('id', array_unique($userIds))
                ->pluck('full_name', 'id')
                ->map(fn ($name, $id) => $name ?: 'User #'.$id)
                ->all();
        }

        if ($hospitalIds !== []) {
            $resolver['hospitals'] = Hospital::query()
                ->whereIn('id', array_unique($hospitalIds))
                ->pluck('hospital_name', 'id')
                ->all();
        }

        if ($factoryIds !== []) {
            $resolver['factories'] = Factory::query()
                ->whereIn('id', array_unique($factoryIds))
                ->pluck('full_name', 'id')
                ->all();
        }

        if ($routeIds !== []) {
            $resolver['routes'] = ParentZone::query()
                ->whereIn('id', array_unique($routeIds))
                ->get(['id', 'parent_zone_code', 'parent_zone_name'])
                ->mapWithKeys(fn (ParentZone $zone) => [(int) $zone->id => $zone->routeListLabel()])
                ->all();
        }

        if ($carIds !== []) {
            $resolver['cars'] = Car::query()
                ->whereIn('id', array_unique($carIds))
                ->pluck('car_no', 'id')
                ->all();
        }

        if ($wasteTypeIds !== []) {
            $resolver['waste_types'] = WasteType::query()
                ->whereIn('id', array_unique($wasteTypeIds))
                ->pluck('waste_name', 'id')
                ->all();
        }

        return $resolver;
    }

    /**
     * @param  array<string, array<int|string, string>>  $resolver
     */
    private function formatValue(string $field, mixed $value, array $resolver): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if ($field === 'doc_date') {
            try {
                return Carbon::parse((string) $value)->format('d/m/Y');
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        if ($field === 'time_in' || $field === 'time_out') {
            return $this->formatTimeValue($value);
        }

        if ($field === 'tankcar') {
            return match ((string) $value) {
                'N' => 'ห้ามขนย้ายถัง',
                'Y' => 'ต้องนำถังขึ้นรถ',
                'X' => 'นำถังขึ้นรถ (บางถัง)',
                default => (string) $value,
            };
        }

        if ($field === 'recurrence_overridden') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'ใช่' : 'ไม่';
        }

        if ($field === 'inactive') {
            return (int) $value === 1 ? 'ยกเลิก' : 'ใช้งาน';
        }

        $id = (int) $value;
        if ($id > 0) {
            $mapped = match ($field) {
                'driver_id' => $resolver['users'][$id] ?? null,
                'hospital_id' => $resolver['hospitals'][$id] ?? null,
                'factory_id' => $resolver['factories'][$id] ?? null,
                'route_parent_zone_id' => $resolver['routes'][$id] ?? null,
                'car_id' => $resolver['cars'][$id] ?? null,
                'waste_type_id' => $resolver['waste_types'][$id] ?? null,
                default => null,
            };

            if ($mapped !== null && $mapped !== '') {
                return (string) $mapped;
            }
        }

        return (string) $value;
    }

    private function formatTimeValue(mixed $value): string
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return '—';
        }

        if (preg_match('/^\d{2}:\d{2}/', $raw)) {
            return substr($raw, 0, 5);
        }

        $digits = preg_replace('/\D/', '', $raw) ?? '';
        if (strlen($digits) >= 4) {
            return substr($digits, 0, 2).':'.substr($digits, 2, 2);
        }

        return $raw;
    }

    private function userDisplayName(User $user): string
    {
        $name = trim((string) ($user->full_name ?: $user->uname ?: ''));

        if ($name === '' || in_array($name, ['ผู้ใช้งาน', 'user', 'User', 'ผู้ใช้'], true)) {
            return 'User #'.(int) $user->id;
        }

        return $name;
    }
}
