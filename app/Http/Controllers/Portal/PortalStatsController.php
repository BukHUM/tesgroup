<?php

namespace App\Http\Controllers\Portal;

use App\Exports\PortalStatsCsvExport;
use App\Http\Controllers\Controller;
use App\Services\Portal\CustomerPortalQueryService;
use App\Services\Portal\CustomerPortalStatsService;
use App\Support\PortalSession;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalStatsController extends Controller
{
    public function __construct(
        private readonly CustomerPortalQueryService $portalQuery,
        private readonly CustomerPortalStatsService $stats,
    ) {}

    public function index(Request $request): View
    {
        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $hospital = $this->portalQuery->hospital($hospitalId);
        abort_if(! $hospital, 404);

        $months = (int) $request->query('months', config('portal.stats_months', 6));
        if (! in_array($months, [3, 6, 12], true)) {
            $months = (int) config('portal.stats_months', 6);
        }

        return view('portal.stats', [
            'hospital' => $hospital,
            'report' => $this->stats->report($hospitalId, $months),
            'months' => $months,
            'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
            'allowedHospitalCount' => count(PortalSession::allowedHospitalIds()),
            'csvExportEnabled' => config('portal.features.stats_csv_export', true),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless(config('portal.features.stats_csv_export', true), 404);

        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $hospital = $this->portalQuery->hospital($hospitalId);
        abort_if(! $hospital, 404);

        $months = (int) $request->query('months', config('portal.stats_months', 6));
        if (! in_array($months, [3, 6, 12], true)) {
            $months = (int) config('portal.stats_months', 6);
        }

        $report = $this->stats->report($hospitalId, $months);

        return PortalStatsCsvExport::download(
            $report['export_rows'] ?? [],
            (string) $hospital->hospital_name,
            $months,
        );
    }
}
