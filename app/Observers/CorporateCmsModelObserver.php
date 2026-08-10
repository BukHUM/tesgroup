<?php

namespace App\Observers;

use App\Models\Corporate\Post;
use Illuminate\Database\Eloquent\Model;

/**
 * WTMS-aligned actor fields + cms_publish enforcement for Corporate CMS models.
 * Audit trail uses AuditableModelObserver (same as WTMS).
 */
class CorporateCmsModelObserver
{
    public function creating(Model $model): void
    {
        $userId = auth()->id();
        if (! $userId || ! ($model instanceof Post)) {
            return;
        }

        if (empty($model->created_by)) {
            $model->created_by = $userId;
        }
        $model->updated_by = $userId;
    }

    public function updating(Model $model): void
    {
        if ($model instanceof Post && auth()->id()) {
            $model->updated_by = auth()->id();
        }
    }

    public function saving(Model $model): void
    {
        $user = auth()->user();
        if (! $user || $user->hasWebPermission('cms_publish')) {
            return;
        }

        if ($model instanceof Post && $model->isDirty('status') && ($model->status ?? null) === 'published') {
            $model->status = 'draft';
            $model->published_at = null;
        }

        if ($model->isFillable('is_published')
            && $model->isDirty('is_published')
            && (bool) $model->is_published === true
        ) {
            $model->is_published = false;
        }
    }
}
