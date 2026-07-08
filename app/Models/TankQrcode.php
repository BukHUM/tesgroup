<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TankQrcode extends Model
{
    protected $table = 'tb_tank_qrcde';

    protected $fillable = [
        'tank_code',
        'tank_name',
        'qrcode',
        'capacity',
        'tank_weight',
        'material_option_id',
        'color_option_id',
        'note',
        'location_note',
        'latitude',
        'longitude',
        'photo_path',
        'hospital_id',
        'inactive',
        'buy_id',
        'gen_lot',
        'update_by',
        'seq',
        'status',
        'onsite',
        'number',
        'tag_company_name',
    ];

    protected $casts = [
        'tank_weight' => 'decimal:2',
        'capacity' => 'decimal:2',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'inactive' => 'integer',
        'buy_id' => 'integer',
        'update_by' => 'integer',
        'seq' => 'integer',
        'hospital_id' => 'integer',
        'status' => 'integer',
        'material_option_id' => 'integer',
        'color_option_id' => 'integer',
    ];

    public function materialOption(): BelongsTo
    {
        return $this->belongsTo(TankOption::class, 'material_option_id');
    }

    public function colorOption(): BelongsTo
    {
        return $this->belongsTo(TankOption::class, 'color_option_id');
    }

    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class, 'hospital_id');
    }

    /** สายงานที่ถังนี้รับผิดชอบ (เฉพาะระดับสาย) */
    public function parentZones(): BelongsToMany
    {
        return $this->belongsToMany(ParentZone::class, 'tb_tank_parent_zone', 'tank_id', 'parent_zone_id')
            ->withTimestamps();
    }

    /**
     * @return list<int>
     */
    public function workRouteIds(): array
    {
        $this->loadMissing('parentZones');

        return $this->parentZones->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'update_by');
    }

    public function resolvedMaterial(): ?string
    {
        return app(\App\Services\TankOptionSyncService::class)->resolveMaterial($this);
    }

    public function resolvedColor(): ?string
    {
        return app(\App\Services\TankOptionSyncService::class)->resolveColor($this);
    }
}
