<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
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

        $context = $this->tracking->buildDisplayContext($hospitalId, $hospital->hospital_name);
        $focus = $this->tracking->focusTransactionForHospital($hospitalId);
        $transaction = null;
        if ($focus) {
            $transaction = $this->portalQuery->findForPortal($hospitalId, (int) $focus->id);
            if (! $transaction && (int) $focus->hospital_id === $hospitalId) {
                $transaction = $focus;
            }
        }

        return view('portal.tracking.index', [
            'hospital' => $hospital,
            'transaction' => $transaction,
            'context' => $context,
            'displayName' => session(PortalSession::KEY_DISPLAY_NAME),
            'allowedHospitalCount' => count(PortalSession::allowedHospitalIds()),
            'pollSeconds' => (int) config('line.track.poll_seconds', 20),
            'tileUrl' => $this->tileLayerUrl(),
            'tileAttribution' => config('line.track.tile_attribution'),
        ]);
    }

    public function data(): JsonResponse
    {
        abort_unless($this->tracking->isEnabled(), 404);

        $hospitalId = (int) PortalSession::hospitalId();
        PortalSession::assertHospitalAllowed($hospitalId);

        $hospital = $this->portalQuery->hospital($hospitalId);
        abort_if(! $hospital, 404);

        $hosLat = GeoDistance::parseCoordinate($hospital->latitude);
        $hosLng = GeoDistance::parseCoordinate($hospital->longitude);
        $context = $this->tracking->buildDisplayContext($hospitalId, $hospital->hospital_name);

        $focus = $this->tracking->focusTransactionForHospital($hospitalId);
        if (! $focus) {
            return $this->jsonContext($context, [
                'status' => 'idle',
                'hospital_name' => $hospital->hospital_name,
                'hospital_lat' => $hosLat,
                'hospital_lng' => $hosLng,
                'has_destination' => $hosLat !== null && $hosLng !== null,
                'has_driver_position' => false,
                'position_source' => PortalVehicleTrackService::POSITION_NONE,
            ]);
        }

        $row = $this->portalQuery->findForPortal($hospitalId, (int) $focus->id) ?? $focus;
        $position = $this->tracking->resolveMapPosition($row);

        if ($position['source'] === PortalVehicleTrackService::POSITION_NONE) {
            return $this->jsonContext($context, [
                'status' => 'idle',
                'ref_no' => $row->display_ref_no,
                'hospital_name' => $hospital->hospital_name,
                'hospital_lat' => $hosLat,
                'hospital_lng' => $hosLng,
                'has_destination' => $hosLat !== null && $hosLng !== null,
                'has_driver_position' => false,
                'position_source' => PortalVehicleTrackService::POSITION_NONE,
            ]);
        }

        $showRoute = $this->tracking->isEnRouteToHospital($hospitalId, $row);
        $destLat = $hosLat;
        $destLng = $hosLng;
        $destName = $hospital->hospital_name;
        $driverLat = $position['lat'];
        $driverLng = $position['lng'];

        $estimate = [
            'distance_km' => null,
            'eta_minutes' => null,
            'eta_label' => null,
            'route' => null,
        ];
        if ($showRoute && $destLat !== null && $destLng !== null) {
            $estimate = $this->routeEstimate->estimate($driverLat, $driverLng, $destLat, $destLng);
        }

        return $this->jsonContext($context, [
            'status' => 'active',
            'ref_no' => $row->display_ref_no,
            'hospital_name' => $destName,
            'hospital_lat' => $destLat,
            'hospital_lng' => $destLng,
            'driver_lat' => $driverLat,
            'driver_lng' => $driverLng,
            'has_driver_position' => true,
            'has_destination' => $destLat !== null && $destLng !== null,
            'show_route' => $showRoute,
            'driver_updated_at' => $position['updated_at'],
            'position_source' => $position['source'],
            'position_is_test' => $position['source'] === PortalVehicleTrackService::POSITION_TEST,
            'distance_km' => $estimate['distance_km'],
            'eta_minutes' => $estimate['eta_minutes'],
            'eta_label' => $estimate['eta_label'],
            'route' => $estimate['route'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $payload
     */
    private function jsonContext(array $context, array $payload): JsonResponse
    {
        return response()->json(array_merge($payload, [
            'headline' => $context['headline'],
            'detail' => $context['detail'],
            'subline' => $context['subline'],
            'situation' => $context['situation'],
            'tracking_label' => $context['tracking_label'],
            'context_ref_no' => $context['ref_no'],
        ]));
    }

    private function tileLayerUrl(): string
    {
        if (config('line.track.use_local_tiles')) {
            return url('/tiles/{z}/{x}/{y}.png');
        }

        return (string) config('line.track.osm_tile_url');
    }
}
