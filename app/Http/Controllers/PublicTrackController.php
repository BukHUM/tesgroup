<?php

namespace App\Http\Controllers;

use App\Models\Hospital;
use App\Models\Transaction;
use App\Services\DriverTrackService;
use App\Services\TrackRouteEstimateService;
use App\Support\GeoDistance;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicTrackController extends Controller
{
    public function __construct(
        private readonly DriverTrackService $driverTrack,
        private readonly TrackRouteEstimateService $routeEstimate,
    ) {}

    public function show(string $token): View
    {
        $transaction = Transaction::query()->where('track_token', $token)->first();
        $active = $transaction && $this->driverTrack->isActive($transaction);

        return view('track.show', [
            'token' => $token,
            'active' => $active,
            'pollSeconds' => (int) config('line.track.poll_seconds', 10),
            'tileUrl' => $this->tileLayerUrl(),
            'tileAttribution' => config('line.track.tile_attribution'),
        ]);
    }

    public function json(string $token)
    {
        $transaction = Transaction::query()
            ->where('track_token', $token)
            ->where('inactive', 0)
            ->first();

        if (! $transaction) {
            return response()->json(['status' => 'not_found'], 404);
        }

        if (! $this->driverTrack->isActive($transaction)) {
            return response()->json([
                'status' => 'expired',
                'message' => 'การติดตามสิ้นสุดแล้ว',
            ]);
        }

        $hospitalId = $transaction->next_hospital_id ?? $transaction->hospital_id;
        $hospital = Hospital::find($hospitalId);

        $hosLat = $hospital ? GeoDistance::parseCoordinate($hospital->latitude) : null;
        $hosLng = $hospital ? GeoDistance::parseCoordinate($hospital->longitude) : null;
        $driverLat = $transaction->driver_last_lat !== null ? (float) $transaction->driver_last_lat : null;
        $driverLng = $transaction->driver_last_lng !== null ? (float) $transaction->driver_last_lng : null;

        $estimate = $this->routeEstimate->estimate($driverLat, $driverLng, $hosLat, $hosLng);

        return response()->json([
            'status' => 'active',
            'ref_no' => $transaction->ref_no,
            'hospital_name' => $hospital?->hospital_name,
            'hospital_lat' => $hosLat,
            'hospital_lng' => $hosLng,
            'driver_lat' => $driverLat,
            'driver_lng' => $driverLng,
            'has_driver_position' => $driverLat !== null && $driverLng !== null,
            'has_destination' => $hosLat !== null && $hosLng !== null,
            'driver_updated_at' => $transaction->driver_location_at?->toIso8601String(),
            'departure_started_at' => $transaction->departure_started_at?->toIso8601String(),
            'distance_km' => $estimate['distance_km'],
            'eta_minutes' => $estimate['eta_minutes'],
            'eta_label' => $estimate['eta_label'],
            'route' => $estimate['route'],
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
