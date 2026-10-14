<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePanelPreferenceRequest;
use App\Support\PanelState;
use Illuminate\Http\Response;

/** Saves whether the current user expanded or collapsed one <x-ui.panel>. */
final class PanelPreferenceController
{
    public function __invoke(UpdatePanelPreferenceRequest $request, PanelState $panels): Response
    {
        $panels->set($request->string('key')->toString(), $request->boolean('expanded'));

        return response()->noContent();
    }
}
