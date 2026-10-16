<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Report PDFs open in the browser by default; download only when asked.
 *
 * Query flags:
 * - (default) / ?inline=1  → Content-Disposition: inline (preview)
 * - ?download=1            → Content-Disposition: attachment
 */
final class ReportPdfDisposition
{
    public static function wantsDownload(Request $request): bool
    {
        if ($request->boolean('download')) {
            return true;
        }

        // Legacy: only force download when inline is explicitly false.
        if ($request->has('inline') && ! $request->boolean('inline')) {
            return true;
        }

        return false;
    }
}
