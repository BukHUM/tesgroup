<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\MobileDeviceLastSeen;
use App\Support\MobileTokenDeviceMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MobileAppLogController extends Controller
{
    private function addCorsHeaders(JsonResponse $response): JsonResponse
    {
        return $response
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin')
            ->header('Access-Control-Allow-Credentials', 'true');
    }

    /**
     * Accept batched mobile diagnostic logs into storage/logs/mobile-app-*.log
     * (channel `mobile_app`). Authenticated user + request IP/UA are always from the server.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'events' => 'required|array|min:1|max:50',
            'events.*.level' => 'required|string|max:20',
            'events.*.message' => 'required|string|max:12000',
            'events.*.occurred_at' => 'nullable|string|max:40',
            'events.*.extra' => 'nullable|array',
            'client' => 'nullable|array',
            'client.app_version' => 'nullable|string|max:64',
            'client.app_build' => 'nullable|string|max:32',
            'client.package_name' => 'nullable|string|max:256',
            'client.uname' => 'nullable|string|max:191',
            'client.device' => 'nullable|array',
            'client.location' => 'nullable|array',
        ]);

        $user = $request->user();
        $baseContext = [
            'ip' => $request->ip(),
            'forwarded_for' => $request->header('X-Forwarded-For'),
            'user_agent' => Str::limit((string) $request->userAgent(), 512, ''),
            'user_id' => $user?->id,
            'server_uname' => $user?->uname,
            'client' => [
                'app_version' => $request->input('client.app_version'),
                'package_name' => $request->input('client.package_name'),
                'uname' => $request->input('client.uname'),
                'device' => $this->truncateDeep($request->input('client.device', []), 4000),
                'location' => $this->truncateDeep($request->input('client.location', []), 2000),
            ],
        ];

        $accepted = 0;
        foreach ($validated['events'] as $event) {
            $level = strtolower((string) $event['level']);
            if (! in_array($level, ['debug', 'info', 'notice', 'warning', 'error', 'critical'], true)) {
                $level = 'info';
            }

            $payload = array_merge($baseContext, [
                'occurred_at' => $event['occurred_at'] ?? null,
                'extra' => $this->truncateDeep($event['extra'] ?? [], 6000),
            ]);

            $message = Str::limit((string) $event['message'], 12000, '…');
            Log::channel('mobile_app')->log($level, $message, $payload);
            $accepted++;
        }

        $token = $user?->currentAccessToken();
        $deviceMeta = MobileTokenDeviceMeta::fromClientPayload(
            is_array($request->input('client.device')) ? $request->input('client.device') : null,
            $request->input('client.app_version'),
            $request->input('client.app_build'),
        );
        if ($token !== null) {
            MobileTokenDeviceMeta::applyToToken($token, $deviceMeta);
        }
        if ($user !== null) {
            MobileDeviceLastSeen::remember((int) $user->id, $deviceMeta);
        }

        return $this->addCorsHeaders(response()->json([
            'fnsuccess' => true,
            'accepted' => $accepted,
        ]));
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function truncateDeep(array $data, int $maxJsonLength): array
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) {
            return ['_error' => 'json_encode_failed'];
        }
        if (strlen($json) <= $maxJsonLength) {
            return $data;
        }

        return ['_truncated' => true, 'preview' => Str::limit($json, $maxJsonLength, '…')];
    }
}
