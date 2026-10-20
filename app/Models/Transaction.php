<?php

namespace App\Models;

use App\Services\TransactionPersonnelService;
use App\Services\TransactionTankService;
use App\Support\SchemaCache;
use App\Support\TransactionRefNo;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $table = 'tb_transaction';

    public const TRIP_NO_MIN = 1;

    public const TRIP_NO_MAX = 5;

    protected $fillable = [
        'inactive',
        'doc_date',
        'trip_no',
        'ref_no',
        'hospital_id',
        'route_parent_zone_id',
        'factory_id',
        'delivery_mode',
        'transfer_factory_id',
        'driver_id',
        'car_id',
        'waste_type_id',
        'note',
        'ref_transaction_id',
        'recurrence_series_id',
        'recurrence_index',
        'recurrence_overridden',
        'created_by',
        'request_edit_by',
        'approve_edit_by',
        'edit_by',
        'new_transaction_id',
        'time_in',
        'time_out',
        'checked_in_at',
        'hospital_checked_out_at',
        'customer_confirmed_at',
        'customer_confirmed_via',
        'allow_portal_defer',
        'allow_portal_defer_by',
        'allow_portal_defer_at',
        'factory_checked_in_at',
        'hub_received_at',
        'completed_at',
        'backlog_resolved_at',
        'merged_into_transaction_id',
        'departure_started_at',
        'next_hospital_id',
        'line_departure_sent_at',
        'line_near_arrival_sent_at',
        'line_hospital_checkin_sent_at',
        'line_hospital_checkout_sent_at',
        'line_customer_confirm_sent_at',
        'line_customer_confirmed_sent_at',
        'line_completed_sent_at',
        'driver_last_lat',
        'driver_last_lng',
        'driver_location_at',
        'track_token',
        'track_expires_at',
        'survey_token',
        'survey_expires_at',
        'tankcar',
        'qty',
        'plan_id',
        'plan_group',
        'contract_id',
        'tn_contract_id',
        'update_by',
        'offline_client_id',
        'offline_synced_at',
        'sync_status',
        'is_emergency_origin',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'doc_date' => 'date',
        'trip_no' => 'integer',
        'hospital_id' => 'integer',
        'route_parent_zone_id' => 'integer',
        'factory_id' => 'integer',
        'delivery_mode' => 'string',
        'transfer_factory_id' => 'integer',
        'driver_id' => 'integer',
        'car_id' => 'integer',
        'waste_type_id' => 'integer',
        'ref_transaction_id' => 'integer',
        'recurrence_overridden' => 'boolean',
        'created_by' => 'integer',
        'request_edit_by' => 'integer',
        'approve_edit_by' => 'integer',
        'edit_by' => 'integer',
        'new_transaction_id' => 'integer',
        'next_hospital_id' => 'integer',
        'checked_in_at' => 'datetime',
        'hospital_checked_out_at' => 'datetime',
        'customer_confirmed_at' => 'datetime',
        'allow_portal_defer' => 'boolean',
        'allow_portal_defer_by' => 'integer',
        'allow_portal_defer_at' => 'datetime',
        'factory_checked_in_at' => 'datetime',
        'hub_received_at' => 'datetime',
        'completed_at' => 'datetime',
        'backlog_resolved_at' => 'datetime',
        'merged_into_transaction_id' => 'integer',
        'departure_started_at' => 'datetime',
        'line_departure_sent_at' => 'datetime',
        'line_near_arrival_sent_at' => 'datetime',
        'line_hospital_checkin_sent_at' => 'datetime',
        'line_hospital_checkout_sent_at' => 'datetime',
        'line_customer_confirm_sent_at' => 'datetime',
        'line_customer_confirmed_sent_at' => 'datetime',
        'line_completed_sent_at' => 'datetime',
        'driver_last_lat' => 'float',
        'driver_last_lng' => 'float',
        'driver_location_at' => 'datetime',
        'track_expires_at' => 'datetime',
        'survey_expires_at' => 'datetime',
        'qty' => 'integer',
        'plan_id' => 'integer',
        'contract_id' => 'integer',
        'tn_contract_id' => 'integer',
        'update_by' => 'integer',
        'offline_synced_at' => 'datetime',
        'is_emergency_origin' => 'boolean',
    ];

    public function getDisplayRefNoAttribute(): string
    {
        return TransactionRefNo::display($this->ref_no, $this->id);
    }

    public static function hasTripNoColumn(): bool
    {
        return SchemaCache::hasColumn('tb_transaction', 'trip_no');
    }

    public static function normalizeTripNo(mixed $value): int
    {
        $n = (int) $value;

        if ($n < self::TRIP_NO_MIN || $n > self::TRIP_NO_MAX) {
            return self::TRIP_NO_MIN;
        }

        return $n;
    }

    public function resolvedTripNo(): int
    {
        return self::normalizeTripNo($this->trip_no ?? self::TRIP_NO_MIN);
    }

    /** รหัสถังสำหรับแสดงผล — จากรายละเอียด (dtl) ก่อน tank_ids */
    public function getDisplayTankIdsAttribute(): string
    {
        return app(TransactionTankService::class)->displayCsv($this);
    }

    public function hasTankInfo(): bool
    {
        return app(TransactionTankService::class)->hasTankInfo($this);
    }

    // Relationships
    public function hospital()
    {
        return $this->belongsTo(Hospital::class, 'hospital_id');
    }

    public function nextHospital()
    {
        return $this->belongsTo(Hospital::class, 'next_hospital_id');
    }

    /** สายงาน (ระดับสายภายใต้ภูมิภาค) ที่เลือกตอนบันทึกรายการ */
    public function routeParentZone()
    {
        return $this->belongsTo(ParentZone::class, 'route_parent_zone_id');
    }

    public function factory()
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function transferFactory()
    {
        return $this->belongsTo(Factory::class, 'transfer_factory_id');
    }

    public function transferLoads()
    {
        return $this->hasMany(TransferLoad::class, 'transaction_id');
    }

    public function isViaTransfer(): bool
    {
        return ($this->delivery_mode ?? 'direct') === 'via_transfer';
    }

    public function wasteType()
    {
        return $this->belongsTo(WasteType::class, 'waste_type_id');
    }

    public function car()
    {
        return $this->belongsTo(Car::class, 'car_id');
    }

    public function driver()
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function worker1()
    {
        return $this->belongsTo(User::class, 'worker_id1');
    }

    public function worker2()
    {
        return $this->belongsTo(User::class, 'worker_id2');
    }

    public function worker3()
    {
        return $this->belongsTo(User::class, 'worker_id3');
    }

    public function worker4()
    {
        return $this->belongsTo(User::class, 'worker_id4');
    }

    public function worker5()
    {
        return $this->belongsTo(User::class, 'worker_id5');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'update_by');
    }

    public function details()
    {
        return $this->hasMany(TransactionDtl::class, 'transaction_id');
    }

    public function transactionWorkers()
    {
        return $this->hasMany(TransactionWorker::class, 'transaction_id');
    }

    public function resolvedDriverId(): ?int
    {
        return app(TransactionPersonnelService::class)->resolveDriverId($this);
    }

    public function resolvedWorkerId(int $seq): ?int
    {
        return app(TransactionPersonnelService::class)->resolveWorkerId($this, $seq);
    }

    public function signatures()
    {
        return $this->hasMany(TransactionSign::class, 'transaction_id');
    }

    public function collectionSatisfaction()
    {
        return $this->hasOne(CollectionSatisfaction::class, 'transaction_id');
    }

    public function recurrenceSeries()
    {
        return $this->belongsTo(TransactionRecurrenceSeries::class, 'recurrence_series_id', 'id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    public function scopePending($query)
    {
        return $query->where('inactive', 0)->whereNull('completed_at');
    }

    public function scopeInProgress($query)
    {
        return $query->where('inactive', 0)->whereNotNull('checked_in_at')->whereNull('completed_at');
    }

    public function scopeCompleted($query)
    {
        return $query->where('inactive', 0)->whereNotNull('completed_at');
    }

    public function scopeCancelled($query)
    {
        return $query->where('inactive', 1);
    }

    public function scopeByStatus($query, $status)
    {
        switch ($status) {
            case 'pending':
                return $query->where('inactive', 0)->whereNull('checked_in_at')->whereNull('completed_at');
            case 'in_progress':
                return $query->where('inactive', 0)->whereNotNull('checked_in_at')->whereNull('completed_at');
            case 'completed':
                return $query->where('inactive', 0)->whereNotNull('completed_at');
            case 'cancelled':
                return $query->where('inactive', 1);
            default:
                return $query;
        }
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('doc_date', [$startDate, $endDate]);
    }

    public function scopeByHospital($query, $hospitalId)
    {
        return $query->where('hospital_id', $hospitalId);
    }

    public function scopeByFactory($query, $factoryId)
    {
        return $query->where('factory_id', $factoryId);
    }

    public function scopeByWasteType($query, $wasteTypeId)
    {
        return $query->where('waste_type_id', $wasteTypeId);
    }

    public function scopeByDriver($query, $driverId)
    {
        return $query->where('driver_id', $driverId);
    }

    public function scopeByCar($query, $carId)
    {
        return $query->where('car_id', $carId);
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('doc_date', '>=', now()->subDays($days)->toDateString());
    }

    public function scopeWithDetails($query)
    {
        return $query->with(['details' => function ($q) {
            $q->where('inactive', 0)->whereNull('delete_at');
        }]);
    }

    public function scopeWithRelations($query)
    {
        return $query->with([
            'hospital:id,hospital_name',
            'factory:id,full_name',
            'wasteType:id,waste_name',
            'driver:id,full_name',
            'car:id,car_no',
        ]);
    }
}
