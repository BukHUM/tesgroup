<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use HasFactory;

    public static bool $recordingEnabled = true;

    protected $table = 'tb_audit_logs';

    protected $fillable = [
        'user_id',
        'action',
        'model_type',
        'model_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'description',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    /**
     * Get the user that owns the audit log.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Create an audit log entry.
     */
    public static function createLog($action, $model = null, $oldValues = null, $newValues = null, $description = null, $userId = null)
    {
        $request = request();
        [$modelId, $modelKey] = self::resolveModelReference($model);

        if ($modelKey !== null) {
            $newValues = array_merge(
                is_array($newValues) ? $newValues : [],
                ['model_key' => $modelKey],
            );
        }

        return self::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'model_type' => $model ? class_basename($model) : null,
            'model_id' => $modelId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'description' => $description,
        ]);
    }

    /**
     * tb_audit_logs.model_id เป็น bigint — โมเดลที่ใช้ UUID/string PK เก็บ key ใน new_values.model_key แทน
     *
     * @return array{0: ?int, 1: ?string}
     */
    public static function resolveModelReference(?Model $model): array
    {
        if ($model === null) {
            return [null, null];
        }

        $key = $model->getKey();
        if ($key === null || $key === '') {
            return [null, null];
        }

        if (is_int($key)) {
            return [$key, null];
        }

        if (is_string($key) && ctype_digit($key)) {
            return [(int) $key, null];
        }

        return [null, (string) $key];
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function withoutRecording(callable $callback)
    {
        $previous = static::$recordingEnabled;
        static::$recordingEnabled = false;

        try {
            return $callback();
        } finally {
            static::$recordingEnabled = $previous;
        }
    }

    /**
     * Log user login.
     */
    public static function logLogin($userId, $description = 'User logged in')
    {
        return self::createLog('login', null, null, null, $description, $userId);
    }

    /**
     * Log user logout.
     */
    public static function logLogout($userId, $description = 'User logged out')
    {
        return self::createLog('logout', null, null, null, $description, $userId);
    }

    /**
     * Log model creation.
     */
    public static function logCreate($model, $description = null, ?array $newValues = null)
    {
        $description = $description ?? 'Created '.class_basename($model);

        return self::createLog('create', $model, null, $newValues, $description);
    }

    /**
     * Log model update.
     */
    public static function logUpdate($model, $oldValues, $description = null, ?array $newValues = null)
    {
        $description = $description ?? 'Updated '.class_basename($model);

        return self::createLog('update', $model, $oldValues, $newValues, $description);
    }

    /**
     * Log model deletion.
     */
    public static function logDelete($model, $description = null, ?array $oldValues = null)
    {
        $description = $description ?? 'Deleted '.class_basename($model);

        return self::createLog('delete', $model, $oldValues, null, $description);
    }

    /**
     * Log view action.
     */
    public static function logView($model, $description = null)
    {
        $description = $description ?? 'Viewed '.class_basename($model);

        return self::createLog('view', $model, null, null, $description);
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    public static function logActivity(string $action, ?string $description = null, ?array $meta = null, $model = null, ?int $userId = null)
    {
        return self::createLog($action, $model, null, $meta, $description, $userId);
    }
}