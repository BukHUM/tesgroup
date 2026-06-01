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

        $context = $this->tracking->buildDisplayContext($hospitalId, $hospital->hospital_name);
        $live = $this->tracking->liveTransactionForHospital($hospitalId);
        $transaction = null;
        if ($live) {
            $transaction = $this->portalQuery->findForPortal($hospitalId, (int) $live->id);
            if (! $transaction && (int) $live->hospital_id === $hospitalId) {
                $transaction = $live;
            }
        }

        return view('portal.tracking.index', [
            'hospital' => $hospital,
            'transaction' => $transaction,
            'context' => $context,
            'driverName' => $transaction ? $this->personnel->driverName($transaction->driver) : null,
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

        $live = $this->tracking->liveTransactionForHospital($hospitalId);
        if (! $live) {
            return $this->jsonContext($context, [
                'status' => 'idle',
                'hospital_name' => $hospital->hospital_name,
                'hospital_lat' => $hosLat,
                'hospital_lng' => $hosLng,
                'has_destination' => $hosLat !== null && $hosLng !== null,
                'has_driver_position' => false,
            ]);
        }

        $row = $this->portalQuery->findForPortal($hospitalId, (int) $live->id) ?? $live;
        $tracking = $this->tracking->resolve($row);

        if (! $tracking['can_poll']) {
            $endedContext = $this->tracking->buildDisplayContext($hospitalId, $hospital->hospital_name);

            return $this->jsonContext($endedContext, [
                'status' => 'ended',
                'tracking_state' => $tracking['state'],
                'ref_no' => $row->display_ref_no,
                'hospital_name' => $hospital->hospital_name,
                'hospital_lat' => $hosLat,
                'hospital_lng' => $hosLng,
                'has_destination' => $hosLat !== null && $hosLng !== null,
                'has_driver_position' => false,
            ]);
        }

        $destId = $this->tracking->destinationHospitalId($row);
        $destHospital = Hospital::find($destId) ?? $hospital;
        $destLat = GeoDistance::parseCoordinate($destHospital->latitude) ?? $hosLat;
        $destLng = GeoDistance::parseCoordinate($destHospital->longitude) ?? $hosLng;
        $driverLat = $row->driver_last_lat !== null ? (float) $row->driver_last_lat : null;
        $driverLng = $row->driver_last_lng !== null ? (float) $row->driver_last_lng : null;

        $estimate = $this->routeEstimate->estimate($driverLat, $driverLng, $destLat, $destLng);
        $activeContext = $this->tracking->buildDisplayContext($hospitalId, $hospital->hospital_name);

        return $this->jsonContext($activeContext, [
            'status' => 'active',
            'ref_no' => $row->display_ref_no,
            'hospital_name' => $destHospital->hospital_name,
            'hospital_lat' => $destLat,
            'hospital_lng' => $destLng,
            'driver_lat' => $driverLat,
            'driver_lng' => $driverLng,
            'has_driver_position' => $driverLat !== null && $driverLng !== null,
            'has_destination' => $destLat !== null && $destLng !== null,
            'driver_updated_at' => $row->driver_location_at?->toIso8601String(),
            'departure_started_at' => $row->departure_started_at?->toIso8601String(),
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
