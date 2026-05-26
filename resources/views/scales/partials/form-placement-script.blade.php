@include('partials.bind-searchable-route-dropdown-script', [
    'prefix' => 'scale_route',
    'hiddenId' => 'route_parent_zone_id',
    'regionDisplayId' => 'scale_route_region_display',
    'routesWindowKey' => 'scaleFormRoutes',
    'routes' => $parentZoneRoutes ?? [],
])

@include('partials.bind-searchable-hospital-dropdown-script', [
    'prefix' => 'scale_hospital',
    'hiddenId' => 'hospital_id',
    'routeHiddenId' => 'route_parent_zone_id',
    'hintId' => 'scale-hospital-hint',
    'hospitals' => $hospitals ?? [],
])
