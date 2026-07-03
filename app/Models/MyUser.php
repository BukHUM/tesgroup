<?php

namespace App\Models;

use App\Models\Concerns\NormalizesUserIdentifiers;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

class MyUser extends Model implements AuthenticatableContract
{
    use Authenticatable;
    use HasApiTokens;
    use NormalizesUserIdentifiers;
    
    protected $table = 'tb_user';
    
    protected $fillable = [
        'inactive',
        'uname',
        'full_name',
        'phone',
        'email',
        'note',
        'password',
        'user_img',
        'user_level',
        'user_code',
        'qrcode',
        'buy_id',
        'update_by',
        'gen_lot',
        'seq',
        'old_uid',
        'mobile_training_mode',
        'mobile_allow_outside_factory_checkin',
        'mobile_show_all_start_work_factories',
        'mobile_device_id',
        'mobile_login_mode',
        'mobile_device_note',
    ];

    protected $casts = [
        'inactive' => 'integer',
        'buy_id' => 'integer',
        'update_by' => 'integer',
        'seq' => 'integer',
    ];

    protected $hidden = [
        'password',
    ];

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'tb_user_roles', 'user_id', 'role_id');
    }
}
