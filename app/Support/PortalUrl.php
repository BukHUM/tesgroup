<?php

namespace App\Support;

final class PortalUrl
{
    public static function login(): string
    {
        return url('/portal/login');
    }

    public static function dashboard(): string
    {
        return url('/portal');
    }

    public static function transactions(?string $tab = null): string
    {
        $params = $tab ? ['tab' => $tab] : [];

        return route('portal.transactions.index', $params);
    }

    public static function transaction(int $transactionId): string
    {
        return route('portal.transactions.show', $transactionId);
    }

    public static function stats(?int $months = null): string
    {
        return $months
            ? route('portal.stats', ['months' => $months])
            : route('portal.stats');
    }
}
