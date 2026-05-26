<?php

namespace App\Support;

use Illuminate\Http\Request;

final class TransactionPersonnelPayload
{
    /**
     * @return array{driver_id: ?int, workers: array<int, int>}
     */
    public static function fromRequest(Request $request): array
    {
        $workersInput = $request->input('workers');
        if ($workersInput !== null && $workersInput !== '') {
            if (is_string($workersInput)) {
                $decoded = json_decode($workersInput, true);
                if (is_array($decoded)) {
                    return self::fromArray([
                        'driver_id' => $request->input('driver_id'),
                        'workers' => $decoded,
                    ]);
                }
            }
            if (is_array($workersInput)) {
                return self::fromArray([
                    'driver_id' => $request->input('driver_id'),
                    'workers' => $workersInput,
                ]);
            }
        }

        $driverId = (int) $request->input('driver_id', 0);

        $workers = [];
        foreach (range(1, 5) as $seq) {
            $uid = (int) $request->input('worker_id'.$seq, 0);
            if ($uid > 0) {
                $workers[$seq] = $uid;
            }
        }

        return [
            'driver_id' => $driverId > 0 ? $driverId : null,
            'workers' => $workers,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{driver_id: ?int, workers: array<int, int>}
     */
    public static function fromArray(array $payload): array
    {
        $driverId = (int) ($payload['driver_id'] ?? 0);

        if (isset($payload['workers']) && is_array($payload['workers'])) {
            $workers = [];
            foreach ($payload['workers'] as $seq => $uid) {
                $uid = (int) $uid;
                if ($uid > 0) {
                    $workers[(int) $seq] = $uid;
                }
            }
        } else {
            $workers = [];
            foreach (range(1, 5) as $seq) {
                $uid = (int) ($payload['worker_id'.$seq] ?? 0);
                if ($uid > 0) {
                    $workers[$seq] = $uid;
                }
            }
        }

        return [
            'driver_id' => $driverId > 0 ? $driverId : null,
            'workers' => $workers,
        ];
    }
}
