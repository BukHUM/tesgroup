<?php

namespace App\Observers;

use App\Support\AuditLogRecorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AuditableModelObserver
{
    /** @var array<string, array{before: array<string, mixed>}> */
    protected static array $pendingUpdates = [];

    /** @var array<string, array<string, mixed>> */
    protected static array $pendingDeletes = [];

    public function updating(Model $model): void
    {
        if (! AuditLogRecorder::shouldRecord($model)) {
            return;
        }

        self::$pendingUpdates[self::pendingKey($model)] = [
            'before' => AuditLogRecorder::modelSnapshotFromOriginal($model),
        ];
    }

    public function created(Model $model): void
    {
        if (! AuditLogRecorder::shouldRecord($model)) {
            return;
        }

        $this->dispatchAfterCommit(fn () => AuditLogRecorder::recordModelCreate($model));
    }

    public function updated(Model $model): void
    {
        if (! AuditLogRecorder::shouldRecord($model)) {
            return;
        }

        $key = self::pendingKey($model);
        $pending = self::$pendingUpdates[$key] ?? null;
        unset(self::$pendingUpdates[$key]);

        if ($pending === null) {
            return;
        }

        $before = $pending['before'];

        $this->dispatchAfterCommit(function () use ($model, $before) {
            AuditLogRecorder::recordModelUpdate($model, $before);
        });
    }

    public function deleting(Model $model): void
    {
        if (! AuditLogRecorder::shouldRecord($model)) {
            return;
        }

        self::$pendingDeletes[self::pendingKey($model)] = AuditLogRecorder::modelSnapshot($model);
    }

    public function deleted(Model $model): void
    {
        if (! AuditLogRecorder::shouldRecord($model)) {
            return;
        }

        $key = self::pendingKey($model);
        $snapshot = self::$pendingDeletes[$key] ?? AuditLogRecorder::modelSnapshot($model);
        unset(self::$pendingDeletes[$key]);

        $this->dispatchAfterCommit(function () use ($model, $snapshot) {
            AuditLogRecorder::recordModelDelete($model, $snapshot);
        });
    }

    protected function dispatchAfterCommit(callable $callback): void
    {
        if (DB::transactionLevel() > 0) {
            DB::afterCommit($callback);

            return;
        }

        $callback();
    }

    protected static function pendingKey(Model $model): string
    {
        return $model::class.':'.($model->getKey() ?? spl_object_id($model));
    }
}
