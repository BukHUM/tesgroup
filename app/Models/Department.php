<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Department extends Model
{
    use HasFactory;

    protected $table = 'tb_department';

    protected $fillable = [
        'inactive',
        'dep_id',
        'dep_name',
        'note',
        'web_login',
        'web_user',
        'web_hospital',
        'web_factory',
        'web_tank',
        'web_waste_type',
        'web_transection',
        'web_qrcode',
        'web_report',
    ];

    protected $casts = [
        'inactive' => 'integer',
    ];

    /**
     * Get the users that belong to the department.
     */
    public function users()
    {
        return $this->hasMany(User::class, 'user_level', 'id');
    }

    /**
     * Scope for active departments
     */
    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    /**
     * Scope for inactive departments
     */
    public function scopeInactive($query)
    {
        return $query->where('inactive', 1);
    }

    /**
     * Get status text attribute
     */
    public function getStatusTextAttribute()
    {
        return $this->inactive == 0 ? 'ใช้งาน' : 'ไม่ใช้งาน';
    }

    /**
     * Get status color attribute
     */
    public function getStatusColorAttribute()
    {
        return $this->inactive == 0 ? 'green' : 'red';
    }
}
