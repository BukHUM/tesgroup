<?php

namespace App\Filament\Concerns;

trait ChecksCmsWebPermission
{
    abstract protected static function cmsPermission(): string;

    public static function canViewAny(): bool
    {
        return static::userHasCmsPermission(static::cmsPermission());
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit($record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete($record): bool
    {
        return static::canViewAny();
    }

    public static function canDeleteAny(): bool
    {
        return static::canViewAny();
    }

    protected static function userHasCmsPermission(string $key): bool
    {
        $user = auth()->user();

        return $user !== null && $user->hasWebPermission($key);
    }

    public static function userCanPublish(): bool
    {
        return static::userHasCmsPermission('cms_publish');
    }
}
