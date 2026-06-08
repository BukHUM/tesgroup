<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tb_roles';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'description',
        'hierarchy_level',
        'inactive',
        'permissions',
        'web_permissions',
        'allow_web_login',
        'allow_mobile_login',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inactive' => 'integer',
            'hierarchy_level' => 'integer',
            'permissions' => 'array',
            'web_permissions' => 'array',
            'allow_web_login' => 'boolean',
            'allow_mobile_login' => 'boolean',
        ];
    }

    /**
     * Get the users that belong to the role.
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'tb_user_roles', 'role_id', 'user_id');
    }

    public function dashboards()
    {
        return $this->belongsToMany(Dashboard::class, 'tb_role_dashboard', 'role_id', 'dashboard_id')
            ->withPivot('is_default', 'mobile_layout_json')
            ->withTimestamps();
    }

    /**
     * ข้อความจาก preset ที่ตรงกับ hierarchy_level (ถ้ามี)
     */
    public function hierarchyPresetLabel(): ?string
    {
        $level = (int) $this->hierarchy_level;

        foreach (config('role_hierarchy.presets', []) as $p) {
            if ((int) ($p['level'] ?? -1) === $level) {
                return $p['label'] ?? null;
            }
        }

        return null;
    }
}