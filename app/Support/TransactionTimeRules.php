<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Hospital;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

final class TransactionTimeRules
{
    public static function isTimeInRequired(Request $request): bool
    {
        if ($request->boolean('collection_schedule_strict')) {
            return true;
        }

        $hospitalId = (int) $request->input('hospital_id', 0);
        if ($hospitalId < 1 || ! SchemaCache::hasTable('tb_hospital')) {
            return false;
        }

        return (bool) Hospital::query()->whereKey($hospitalId)->value('collection_schedule_strict');
    }

    /**
     * @return list<string>
     */
    public static function timeIn(Request $request): array
    {
        return [
            self::isTimeInRequired($request) ? 'required' : 'nullable',
            'date_format:H:i',
        ];
    }

    /**
     * @return list<string>
     */
    public static function timeOut(): array
    {
        return ['nullable', 'date_format:H:i'];
    }

    public static function normalizeRequestTimes(FormRequest $request): void
    {
        $merge = [];
        foreach (['time_in', 'time_out'] as $key) {
            if (! $request->exists($key)) {
                continue;
            }

            $raw = $request->input($key);
            if ($raw === null || $raw === '') {
                $merge[$key] = null;

                continue;
            }

            if (! is_string($raw)) {
                continue;
            }

            $normalized = TimeHhmm::normalize($raw);
            if ($normalized === '') {
                $merge[$key] = null;
            } elseif ($normalized !== null) {
                $merge[$key] = $normalized;
            }
        }

        if ($merge !== []) {
            $request->merge($merge);
        }
    }
}
