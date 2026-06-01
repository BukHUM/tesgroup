<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Portal\CustomerPortalQueryService;
use App\Support\PortalSession;
use Illuminate\View\View;

class PortalDashboardController extends Controller
{
    public function __construct(
        private readonly CustomerPortalQueryService $portalQuery,
    ) {}

    public function index(): View
    {
        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $hospital = $this->portalQuery->hospital($hospitalId);
        abort_if(! $hospital, 404);

        return view('portal.dashboard', [
            'hospital' => $hospital,
            'contract' => $this->portalQuery->contractSummary($hospital),
            'hasContractDocument' => $this->portalQuery->hasContractDocument($hospital),
            'scheduleDisplay' => $this->portalQuery->collectionScheduleDisplay($hospital),
            'scheduleStrict' => (bool) $hospital->collection_schedule_strict,
            'upcoming' => $this->portalQuery->upcomingSummary($hospitalId),
            'tomorrow' => $this->portalQuery->tomorrowSummary($hospitalId),
            'counts' => $this->portalQuery->statusCounts($hospitalId),
            'contactRequestEnabled' => config('portal.features.contact_request', true),
            'vehicleTrackingEnabled' => config('portal.features.vehicle_tracking', true),
            'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
            'allowedHospitalCount' => count(PortalSession::allowedHospitalIds()),
        ]);
    }
}
