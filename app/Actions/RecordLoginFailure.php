<?php

declare(strict_types=1);

namespace App\Actions;

use App\Support\AuditLogRecorder;

/**
 * One business write: record a failed web/API login attempt for the audit trail.
 */
final class RecordLoginFailure
{
    public function handle(string $identifier, string $internalReason): void
    {
        AuditLogRecorder::recordLoginFailed($identifier, $internalReason);
    }
}
