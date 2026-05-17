<?php

namespace App\Http\Controllers\Concerns;

use App\Support\AuditLogRecorder;
use Illuminate\Database\Eloquent\Model;

trait RecordsAuditLog
{
    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function auditSnapshot(Model $model, array $extra = []): array
    {
        return AuditLogRecorder::modelSnapshot($model, $extra);
    }

    protected function auditRecordCreate(Model $model, array $extra = []): void
    {
        $model->refresh();
        AuditLogRecorder::recordModelCreate($model, $extra);
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $extra
     */
    protected function auditRecordUpdate(Model $model, array $before, array $extra = []): void
    {
        $model->refresh();
        AuditLogRecorder::recordModelUpdate($model, $before, $extra);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    protected function auditRecordDelete(Model $model, array $snapshot): void
    {
        AuditLogRecorder::recordModelDelete($model, $snapshot);
    }
}
