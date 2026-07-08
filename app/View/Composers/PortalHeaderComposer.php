<?php

namespace App\View\Composers;

use Illuminate\View\View;

class PortalHeaderComposer
{
    public function compose(View $view): void
    {
        $view->with('vehicleTrackingEnabled', (bool) config('portal.features.vehicle_tracking', true));
        $view->with('contactRequestEnabled', (bool) config('portal.features.contact_request', true));
    }
}
