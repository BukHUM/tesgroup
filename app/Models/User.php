<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tb_user';

    /**
     * Get the name of the unique identifier for the user.
     *
     * @return string
     */
    public function getAuthIdentifierName()
    {
        return 'id';
    }

    /**
     * Get the name attribute for authentication.
     *
     * @return string
     */
    public function getNameAttribute()
    {
        return $this->full_name ?: $this->uname;
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'password',
        'remember_token',
        'inactive',
        'uname',
        'full_name',
        'phone',
        'note',
        'user_img',
        'user_level',
        'user_code',
        'qrcode',
        'buy_id',
        'update_by',
        'gen_lot',
        'seq',
        'old_uid',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'inactive' => 'integer',
            'buy_id' => 'integer',
            'update_by' => 'integer',
            'seq' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }


    /**
     * Get the department that the user belongs to.
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'user_level', 'dep_id');
    }

    /**
     * Get the roles that belong to the user.
     */
    public function roles()
    {
        return $this->belongsToMany(\App\Models\Role::class, 'tb_user_roles', 'user_id', 'role_id');
    }

    public function feedbackTickets()
    {
        return $this->hasMany(FeedbackTicket::class, 'user_id');
    }

    /**
     * บทบาทที่ยังใช้งาน (inactive = 0) โหลดครั้งเดียวต่อ request เพื่อลด query ซ้ำ
     *
     * @return Collection<int, Role>
     */
    protected function cachedActiveRoles(): Collection
    {
        if (! array_key_exists('active_roles', $this->relations)) {
            $roleTable = $this->roles()->getRelated()->getTable();
            $this->setRelation(
                'active_roles',
                $this->roles()->where($roleTable.'.inactive', 0)->get()
            );
        }

        return $this->getRelation('active_roles');
    }

    public function isAdmin(): bool
    {
        return $this->cachedActiveRoles()->contains('name', 'Admin');
    }

    /**
     * สิทธิ์หน้าเว็บจาก web_permissions ของบทบาทที่ active
     */
    public function hasWebPermission(string $key): bool
    {
        foreach ($this->cachedActiveRoles() as $role) {
            $wp = $role->web_permissions ?? [];
            if (! empty($wp[$key])) {
                return true;
            }
        }

        return false;
    }

    /**
     * จัดการคำขอ feedback (รายการแอดมิน / แก้สถานะ / แนบไฟล์ / ลบไฟล์แนบของผู้อื่น)
     */
    public function canManageFeedbackTickets(): bool
    {
        return $this->isAdmin() || $this->hasWebPermission('feedback_tickets');
    }


    /**
     * Get the user's status text
     */
    public function getStatusTextAttribute()
    {
        return $this->inactive == 0 ? 'ใช้งาน' : 'ระงับ';
    }

    /**
     * Get the user's status color
     */
    public function getStatusColorAttribute()
    {
        return $this->inactive == 0 ? 'green' : 'red';
    }

    /**
     * Get the user's display name
     */
    public function getDisplayNameAttribute()
    {
        return $this->full_name ?: $this->uname;
    }

    /**
     * Scope for active users
     */
    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    /**
     * Scope for inactive users
     */
    public function scopeInactive($query)
    {
        return $query->where('inactive', 1);
    }

}
