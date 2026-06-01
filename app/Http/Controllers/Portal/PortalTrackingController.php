<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Hospital;
use App\Models\Transaction;
use App\Services\Portal\CustomerPortalQueryService;
use App\Services\Portal\PortalPersonnelPresenter;
use App\Services\Portal\PortalVehicleTrackService;
use App\Services\TrackRouteEstimateService;
use App\Support\GeoDistance;
use App\Support\PortalSession;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PortalTrackingController extends Controller
{
    public function __construct(
        private readonly CustomerPortalQueryService $portalQuery,
        private readonly PortalVehicleTrackService $tracking,
        private readonly PortalPersonnelPresenter $personnel,
        private readonly TrackRouteEstimateService $routeEstimate,
    ) {}

    public function index(): View
    {
        abort_unless($this->tracking->isEnabled(), 404);

        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $hospital = $this->portalQuery->hospital($hospitalId);
        abort_if(! $hospital, 404);

        $items = $this->tracking->listForHospital($hospitalId);

        return view('portal.tracking.index', [
            'hospital' => $hospital,
            'items' => $items,
            'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
            'allowedHospitalCount' => count(PortalSession::allowedHospitalIds()),
        ]);
    }

    public function show(int $transaction): View
    {
        abort_unless($this->tracking->isEnabled(), 404);

        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $row = $this->portalQuery->findForPortal($hospitalId, $transaction);
        abort_if(! $row, 404);

        $tracking = $this->tracking->resolve($row);

        return view('portal.tracking.show', [
            'hospital' => $this->portalQuery->hospital($hospitalId),
            'transaction' => $row,
            'tracking' => $tracking,
            'driverName' => $this->personnel->driverName($row->driver),
            'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
            'allowedHospitalCount' => count(PortalSession::allowedHospitalIds()),
            'pollSeconds' => (int) config('line.track.poll_seconds', 20),
            'tileUrl' => $this->tileLayerUrl(),
            'tileAttribution' => config('line.track.tile_attribution'),
        ]);
    }

    public function data(int $transaction): JsonResponse
    {
        abort_unless($this->tracking->isEnabled(), 404);

        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $row = $this->portalQuery->findForPortal($hospitalId, $transaction);
        if (! $row) {
            return response()->json(['status' => 'not_found'], 404);
        }

        $tracking = $this->tracking->resolve($row);
        if (! $tracking['can_poll']) {
            return response()->json([
                'status' => 'ended',
                'message' => $tracking['message'],
                'tracking_state' => $tracking['state'],
            ]);
        }

        $hospitalIdDest = $row->next_hospital_id ?? $row->hospital_id;
        $hospital = Hospital::find($hospitalIdDest);

        $hosLat = $hospital ? GeoDistance::parseCoordinate($hospital->latitude) : null;
        $hosLng = $hospital ? GeoDistance::parseCoordinate($hospital->longitude) : null;
        $driverLat = $row->driver_last_lat !== null ? (float) $row->driver_last_lat : null;
        $driverLng = $row->driver_last_lng !== null ? (float) $row->driver_last_lng : null;

        $estimate = $this->routeEstimate->estimate($driverLat, $driverLng, $hosLat, $hosLng);

        return response()->json([
            'status' => 'active',
            'ref_no' => $row->display_ref_no,
            'hospital_name' => $hospital?->hospital_name,
            'hospital_lat' => $hosLat,
            'hospital_lng' => $hosLng,
            'driver_lat' => $driverLat,
            'driver_lng' => $driverLng,
            'has_driver_position' => $driverLat !== null && $driverLng !== null,
            'has_destination' => $hosLat !== null && $hosLng !== null,
            'driver_updated_at' => $row->driver_location_at?->toIso8601String(),
            'departure_started_at' => $row->departure_started_at?->toIso8601String(),
            'distance_km' => $estimate['distance_km'],
            'eta_minutes' => $estimate['eta_minutes'],
            'eta_label' => $estimate['eta_label'],
            'route' => $estimate['route'],
            'tracking_label' => $tracking['label'],
        ]);
    }

    private function tileLayerUrl(): string
    {
        if (config('line.track.use_local_tiles')) {
            return url('/tiles/{z}/{x}/{y}.png');
        }

        return (string) config('line.track.osm_tile_url');
    }
}
