<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Dashboard extends Model
{
    public const CODE_EXECUTIVE = 'executive';

    public const CODE_OPERATIONS = 'operations';

    public const CODE_ADMIN = 'admin';

    public const CODE_DEFAULT = 'default';

    protected $table = 'tb_dashboards';

    protected $fillable = [
        'code',
        'name',
        'description',
        'mobile_layout_json',
        'sort_order',
        'inactive',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'inactive' => 'integer',
            'mobile_layout_json' => 'array',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'tb_role_dashboard', 'dashboard_id', 'role_id')
            ->withPivot('is_default', 'mobile_layout_json')
            ->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    public function viewPartial(): string
    {
        return match ($this->code) {
            self::CODE_EXECUTIVE => 'dashboard.partials.executive',
            self::CODE_OPERATIONS => 'dashboard.partials.operations',
            self::CODE_ADMIN => 'dashboard.partials.admin',
            default => 'dashboard.partials.default',
        };
    }
}
