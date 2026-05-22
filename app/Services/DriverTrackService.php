<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Str;

class DriverTrackService
{
    public function ensureTrackToken(Transaction $transaction): string
    {
        if ($transaction->track_token && $this->isActive($transaction)) {
            return $transaction->track_token;
        }

        $transaction->track_token = Str::random(48);
        $transaction->track_expires_at = $this->defaultExpiresAt($transaction);
        $transaction->save();

        return $transaction->track_token;
    }

    public function trackUrl(Transaction $transaction): string
    {
        $token = $transaction->track_token ?: $this->ensureTrackToken($transaction);

        return url('/track/'.$token);
    }

    public function isActive(Transaction $transaction): bool
    {
        if ($transaction->inactive || ! $transaction->track_token) {
            return false;
        }

        if ($transaction->completed_at) {
            return false;
        }

        if ($transaction->track_expires_at && $transaction->track_expires_at->isPast()) {
            return false;
        }

        return (bool) $transaction->departure_started_at;
    }

    public function findActiveByToken(string $token): ?Transaction
    {
        $transaction = Transaction::query()
            ->where('track_token', $token)
            ->where('inactive', 0)
            ->first();

        if (! $transaction || ! $this->isActive($transaction)) {
            return null;
        }

        return $transaction;
    }

    public function expire(Transaction $transaction): void
    {
        if (! $transaction->track_expires_at || $transaction->track_expires_at->isFuture()) {
            $transaction->track_expires_at = now();
            $transaction->save();
        }
    }

    private function defaultExpiresAt(Transaction $transaction): \Illuminate\Support\Carbon
    {
        $hours = (int) config('line.track.token_ttl_hours', 48);

        return ($transaction->departure_started_at ?? now())->copy()->addHours($hours);
    }
}
