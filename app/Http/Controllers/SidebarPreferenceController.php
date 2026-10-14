<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSidebarPreferenceRequest;
use App\Support\Navigation;
use App\Support\UserPreferences;
use Illuminate\Http\Response;

/** Saves the current user's sidebar state (expanded groups + desktop collapsed). */
final class SidebarPreferenceController
{
    public function __invoke(UpdateSidebarPreferenceRequest $request, UserPreferences $preferences): Response
    {
        $preferences->set(Navigation::PREFERENCE_KEY, $request->preference());

        return response()->noContent();
    }
}
