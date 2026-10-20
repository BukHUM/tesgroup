<?php

namespace App\Models;

use App\Support\HospitalBillingRateType;
use App\Support\HospitalCollectionSchedule;
use App\Support\TransactionCollectionMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Hospital extends Model
{
    protected $table = 'tb_hospital';

    protected $fillable = [
        'inactive',
        'hospital_name',
        'tel',
        'time_in',
        'time_out',
        'latitude',
        'longitude',
        'address',
        'zone_id',
        'hospital_code',
        'hospital_type_id',
        'payment_type1',
        'payment_type2',
        'payment_type3',
        'billing_rate_amount',
        'billing_monthly_cap_kg',
        'billing_note',
        'note',
        'customer_confirm_pin_hash',
        'customer_sign_mode',
        'collection_schedule_note',
        'collection_schedule',
        'collection_schedule_strict',
        'contract_document_path',
        'contract_document_original_name',
        'contract_start_date',
        'contract_end_date',
        'parent_zone_id',
        'default_factory_id',
        'default_tankcar',
        'old_hospital_id',
        'contract_id',
        'line_notify_enabled',
        'line_near_distance_km',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'collection_schedule' => 'array',
        'collection_schedule_strict' => 'boolean',
        'contract_start_date' => 'date',
        'contract_end_date' => 'date',
        'inactive' => 'integer',
        'line_notify_enabled' => 'boolean',
        'line_near_distance_km' => 'float',
        'parent_zone_id' => 'integer',
        'default_factory_id' => 'integer',
        'contract_id' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
        'hospital_type_id' => 'integer',
        'billing_rate_amount' => 'decimal:2',
        'billing_monthly_cap_kg' => 'decimal:2',
    ];

    // Relationships
    public function hospitalType()
    {
        return $this->belongsTo(HospitalType::class, 'hospital_type_id');
    }

    public function emails()
    {
        return $this->hasMany(HospitalEmail::class, 'hospital_id');
    }

    public function activeEmails()
    {
        return $this->emails()->where('inactive', 0);
    }

    public function parentZone()
    {
        return $this->belongsTo(ParentZone::class, 'parent_zone_id');
    }

    public function defaultFactory()
    {
        return $this->belongsTo(Factory::class, 'default_factory_id');
    }

    /** สถานะการขนย้ายถังเริ่มต้นตอนเพิ่มรายการเก็บขน — ไม่ได้ตั้งไว้ให้ใช้ขยะโยน (N) */
    public function resolvedDefaultTankcar(): string
    {
        return TransactionCollectionMode::normalizeTankcar(
            is_string($this->default_tankcar) ? $this->default_tankcar : null,
        );
    }

    /** ภูมิภาค (ระดับภาค) ที่โรงพยาบาลสังกัด — ถ้าผูกสายงานใช้ parent_id ของสาย */
    public function resolvedRegionId(): ?int
    {
        $this->loadMissing('parentZone');
        $zone = $this->parentZone;
        if ($zone === null) {
            return null;
        }
        if ($zone->isAllRegionsRoute()) {
            return null;
        }

        return $zone->parent_id !== null ? (int) $zone->parent_id : (int) $zone->id;
    }

    public function contracts()
    {
        return $this->hasMany(HospitalContract::class, 'hospital_id');
    }

    /** วันสิ้นสุดสัญญาที่ใช้ใน UI / recurrence (inline บน รพ. เป็นหลัก) */
    public function effectiveContractEndDate(): ?\Carbon\CarbonInterface
    {
        return $this->contract_end_date;
    }

    public function hasCustomerConfirmPin(): bool
    {
        return filled($this->customer_confirm_pin_hash);
    }

    public function setCustomerConfirmPin(string $pin): void
    {
        $this->customer_confirm_pin_hash = \Illuminate\Support\Facades\Hash::make($pin);
    }

    public function usesInheritedCustomerSignMode(): bool
    {
        $raw = strtolower(trim((string) ($this->customer_sign_mode ?? '')));

        return $raw === '' || $raw === 'inherit';
    }

    public function resolvedCustomerSignMode(): string
    {
        return app(\App\Services\Mobile\MobileSignModeService::class)
            ->customerModeForHospital($this);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'hospital_id');
    }

    public function activeTransactions()
    {
        return $this->transactions()->where('inactive', 0);
    }

    /** มีรายการเก็บขนที่ยัง active ใน tb_transaction */
    public function scopeWithActiveCollectionTransactions(Builder $query): Builder
    {
        return $query->whereHas('activeTransactions');
    }

    public function scopeWithoutActiveCollectionTransactions(Builder $query): Builder
    {
        return $query->whereDoesntHave('activeTransactions');
    }

    public function hasActiveCollectionTransactions(): bool
    {
        $count = $this->getAttribute('active_collection_transactions_count');
        if ($count !== null) {
            return (int) $count > 0;
        }

        return $this->activeTransactions()->exists();
    }

    public function lineRecipients()
    {
        return $this->hasMany(HospitalLineRecipient::class, 'hospital_id');
    }

    public function activeLineRecipients()
    {
        return $this->lineRecipients()->where('is_active', true);
    }

    public function portalAccess()
    {
        return $this->hasMany(HospitalPortalAccess::class, 'hospital_id');
    }

    public function activePortalAccess()
    {
        return $this->portalAccess()->where('is_active', true);
    }

    // Scopes
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('inactive', 0);
    }

    /** มีตารางเวลาเข้าเก็บ (JSON หรือหมายเหตุเก่า) */
    public function scopeWithScheduleContent(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where(function (Builder $q2) {
                $q2->whereNotNull('collection_schedule')
                    ->where('collection_schedule', '!=', '')
                    ->whereRaw("CAST(collection_schedule AS CHAR) NOT IN ('null', '{}', '[]')");
            })->orWhere(function (Builder $q2) {
                $q2->whereNotNull('collection_schedule_note')
                    ->where('collection_schedule_note', '!=', '');
            });
        });
    }

    public function scopeWithoutScheduleContent(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where(function (Builder $q2) {
                $q2->whereNull('collection_schedule')
                    ->orWhere('collection_schedule', '=', '')
                    ->orWhereRaw("CAST(collection_schedule AS CHAR) IN ('null', '{}', '[]')");
            })->where(function (Builder $q2) {
                $q2->whereNull('collection_schedule_note')
                    ->orWhere('collection_schedule_note', '=', '');
            });
        });
    }

    public function scopeStrictSchedule(Builder $query): Builder
    {
        return $query->where('collection_schedule_strict', true);
    }

    public function scopeLineNotifyEnabled(Builder $query): Builder
    {
        return $query->where('line_notify_enabled', true);
    }

    /** มีผู้รับ LINE ที่ผูกและใช้งานอยู่ */
    public function scopeWithActiveLineRecipients(Builder $query): Builder
    {
        return $query->whereHas('activeLineRecipients');
    }

    /** ยังไม่มีผู้รับ LINE ที่ผูก */
    public function scopeWithoutActiveLineRecipients(Builder $query): Builder
    {
        return $query->whereDoesntHave('activeLineRecipients');
    }

    /** โรงที่ต้องตรวจสอบข้อมูล (ขาดพิกัด / สายงาน / ภูมิภาค / LINE) */
    public function scopeNeedsDataReview(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where(function (Builder $inner) {
                $inner->whereNull('latitude')->orWhere('latitude', '=', '')
                    ->orWhereNull('longitude')->orWhere('longitude', '=', '');
            })->orWhere(function (Builder $inner) {
                $inner->whereNull('parent_zone_id')
                    ->orWhereHas('parentZone', function (Builder $zoneQuery) {
                        $zoneQuery->whereNull('parent_id')
                            ->where('applies_all_regions', false);
                    });
            })->orWhereDoesntHave('activeLineRecipients');
        });
    }

    public function scopeContractExpiringWithinDays(Builder $query, int $days = 30): Builder
    {
        $today = now()->startOfDay();
        $until = now()->addDays($days)->endOfDay();

        return $query->whereNotNull('contract_end_date')
            ->whereBetween('contract_end_date', [$today, $until]);
    }

    public function scopeLineWithoutCoordinates(Builder $query): Builder
    {
        return $query->lineNotifyEnabled()->where(function (Builder $q) {
            $q->whereNull('latitude')->orWhere('latitude', '=', '')
                ->orWhereNull('longitude')->orWhere('longitude', '=', '');
        });
    }

    /** ยังไม่มี latitude/longitude ครบ */
    public function scopeWithoutCoordinates(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('latitude')->orWhere('latitude', '=', '')
                ->orWhereNull('longitude')->orWhere('longitude', '=', '');
        });
    }

    /** มี latitude/longitude ครบ */
    public function scopeWithCoordinates(Builder $query): Builder
    {
        return $query->whereNotNull('latitude')->where('latitude', '!=', '')
            ->whereNotNull('longitude')->where('longitude', '!=', '');
    }

    /** ยังไม่มีที่อยู่ (ช่อง address ว่าง) */
    public function scopeWithoutAddress(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('address')->orWhere('address', '=', '');
        });
    }

    /** ยังไม่ผูกสายงาน (ไม่มี parent_zone หรือผูกแค่ระดับภาค) */
    public function scopeWithoutWorkRoute(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('parent_zone_id')
                ->orWhereHas('parentZone', function (Builder $zoneQuery) {
                    $zoneQuery->whereNull('parent_id')
                        ->where('applies_all_regions', false);
                });
        });
    }

    public function hasCollectionScheduleContent(): bool
    {
        return HospitalCollectionSchedule::hasContent(
            is_array($this->collection_schedule) ? $this->collection_schedule : null,
            $this->collection_schedule_note
        );
    }

    /** สรุปสั้นสำหรับตารางรายการ */
    public function collectionScheduleSummary(int $limit = 72): string
    {
        $schedule = is_array($this->collection_schedule) ? $this->collection_schedule : null;
        $display = HospitalCollectionSchedule::forDisplay($schedule, $this->collection_schedule_note);

        if (! $display['hasContent']) {
            return '';
        }

        if ($display['uniformSlots'] !== null && count($display['rows']) >= 2) {
            $text = 'ทุกวัน '.implode(', ', $display['uniformSlots']);
        } else {
            $text = HospitalCollectionSchedule::toDisplayText($schedule, $this->collection_schedule_note);
            $text = str_replace("\n", ' · ', $text);
        }

        return Str::limit($text, $limit);
    }

    public function hasCoordinates(): bool
    {
        return filled($this->latitude) && filled($this->longitude);
    }

    /** ชื่อสายงาน (ระดับสายภายใต้ภูมิภาค) สำหรับแสดงในรายการถัง ฯลฯ */
    public function workRouteDisplayLabel(): ?string
    {
        $zone = $this->parentZone;
        if (! $zone || ! $zone->isRoute()) {
            return null;
        }

        $zone->loadMissing(['parentZone', 'thailandProvinces']);

        return $zone->routeHospitalDisplayLabel();
    }

    /** โรงพยาบาลผูกสายงานแล้ว (ไม่ใช่แค่ระดับภูมิภาค) */
    public function hasAssignedWorkRoute(): bool
    {
        $this->loadMissing('parentZone');

        return (bool) $this->parentZone?->isRoute();
    }

    /** บรรทัดรองใน dropdown เลือกโรงพยาบาล (ฟอร์มรายการเก็บขน) */
    public function transactionDropdownSubline(): string
    {
        $code = trim((string) ($this->hospital_code ?? ''));
        $codeLabel = $code !== '' ? $code : '—';
        $routeLabel = 'ยังไม่ระบุสาย';
        $regionLabel = '—';

        $zone = $this->parentZone;
        if ($zone !== null) {
            $zone->loadMissing('parentZone');
            if ($zone->isRoute()) {
                $routeCode = trim((string) ($zone->parent_zone_code ?? ''));
                if ($routeCode !== '') {
                    $routeLabel = preg_match('/^สาย/u', $routeCode) ? $routeCode : 'สาย '.$routeCode;
                }
                $regionLabel = $zone->isAllRegionsRoute()
                    ? 'ทุกภูมิภาค'
                    : ($zone->parentZone?->parent_zone_name ?? '—');
            } else {
                $regionLabel = $zone->parent_zone_name ?? '—';
            }
        }

        return "รหัส: {$codeLabel} - {$routeLabel} - {$regionLabel}";
    }

    /**
     * @return array{
     *     total: int, active: int, new: int, suspended: int,
     *     strict: int, has_schedule: int, line_linked: int, line_notify: int,
     *     contract_expiring: int, line_no_coords: int, strict_no_schedule: int,
     *     no_coords: int, no_route: int,
     *     active_pct: int
     * }
     */
    public static function indexSummaryStats(): array
    {
        $newThreshold = now()->subMonth();
        $contractUntil = now()->addDays(30)->endOfDay();

        $row = static::query()
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN inactive = 0 THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN inactive = 1 THEN 1 ELSE 0 END) as suspended,
                SUM(CASE WHEN inactive = 0 AND created_at >= ? THEN 1 ELSE 0 END) as new_count,
                SUM(CASE WHEN inactive = 0 AND collection_schedule_strict = 1 THEN 1 ELSE 0 END) as strict_count,
                SUM(CASE WHEN inactive = 0 AND line_notify_enabled = 1 THEN 1 ELSE 0 END) as line_count,
                SUM(CASE WHEN inactive = 0 AND contract_end_date IS NOT NULL AND contract_end_date >= CURDATE() AND contract_end_date <= ? THEN 1 ELSE 0 END) as contract_expiring,
                SUM(CASE WHEN inactive = 0 AND line_notify_enabled = 1 AND (latitude IS NULL OR latitude = \'\' OR longitude IS NULL OR longitude = \'\') THEN 1 ELSE 0 END) as line_no_coords,
                SUM(CASE WHEN inactive = 0 AND collection_schedule_strict = 1
                    AND (collection_schedule IS NULL OR collection_schedule = \'\' OR CAST(collection_schedule AS CHAR) IN (\'null\', \'{}\', \'[]\'))
                    AND (collection_schedule_note IS NULL OR collection_schedule_note = \'\')
                    THEN 1 ELSE 0 END) as strict_no_schedule_count
            ', [$newThreshold, $contractUntil])
            ->first();

        $total = (int) ($row->total ?? 0);
        $active = (int) ($row->active ?? 0);

        $hasSchedule = static::query()->active()->withActiveCollectionTransactions()->count();
        $lineLinked = static::query()->active()->withActiveLineRecipients()->count();
        $lineNotLinked = max(0, $active - $lineLinked);
        $noCoords = static::query()->active()->withoutCoordinates()->count();
        $noRoute = static::query()->active()->withoutWorkRoute()->count();
        $missingRegion = static::query()->active()->whereNull('parent_zone_id')->count();
        $dataReview = static::query()->active()->needsDataReview()->count();

        return [
            'total' => $total,
            'active' => $active,
            'new' => (int) ($row->new_count ?? 0),
            'suspended' => (int) ($row->suspended ?? 0),
            'strict' => (int) ($row->strict_count ?? 0),
            'has_schedule' => $hasSchedule,
            'line_linked' => $lineLinked,
            'line_not_linked' => $lineNotLinked,
            'line_notify' => (int) ($row->line_count ?? 0),
            'contract_expiring' => (int) ($row->contract_expiring ?? 0),
            'line_no_coords' => (int) ($row->line_no_coords ?? 0),
            'strict_no_schedule' => (int) ($row->strict_no_schedule_count ?? 0),
            'no_coords' => $noCoords,
            'no_route' => $noRoute,
            'missing_region' => $missingRegion,
            'data_review' => $dataReview,
            'active_pct' => $total > 0 ? (int) round(($active / $total) * 100) : 0,
        ];
    }

    // Accessors
    public function getNameAttribute()
    {
        return $this->hospital_name;
    }

    /** ประเภท รพ. — FK ก่อน แล้ว fallback คอลัมน์ string */
    public function resolvedHospitalType(): ?string
    {
        return app(\App\Services\HospitalTypeSyncService::class)->resolveTypeName($this);
    }

    /** อีเมลหลัก — จาก tb_hospital_email */
    public function resolvedPrimaryEmail(): ?string
    {
        return app(\App\Services\HospitalEmailSyncService::class)->resolvePrimaryEmail($this);
    }

    /** คีย์ประเภทคิดเงิน (per_trip / per_kg / monthly_flat) จาก payment_type1 เดิม */
    public function billingRateTypeKey(): ?string
    {
        return HospitalBillingRateType::keyFromLegacyLabel($this->payment_type1);
    }

    /** ชื่อประเภทคิดเงินภาษาไทย */
    public function billingRateTypeLabel(): string
    {
        $key = $this->billingRateTypeKey();
        if ($key !== null) {
            return HospitalBillingRateType::labelForKey($key) ?? '—';
        }

        return filled($this->payment_type1) ? (string) $this->payment_type1 : '—';
    }

    /** หน่วยอัตรา เช่น บาท/กก. */
    public function billingAmountUnitLabel(): ?string
    {
        return HospitalBillingRateType::amountUnitLabel($this->billingRateTypeKey());
    }

    /** ค่าเดิมของฟอร์ม/API (email011 … email05) จาก junction */
    public function legacyEmail(string $legacyColumn): ?string
    {
        return app(\App\Services\HospitalEmailSyncService::class)->resolveLegacyColumn($this, $legacyColumn);
    }

    public function getAttribute($key)
    {
        if (in_array($key, \App\Support\HospitalEmailPayload::LEGACY_COLUMNS, true)) {
            return $this->legacyEmail($key);
        }

        return parent::getAttribute($key);
    }
}
