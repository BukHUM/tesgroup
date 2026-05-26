@include('partials.bind-searchable-route-dropdown-script', [
    'prefix' => 'inverter_route',
    'hiddenId' => 'route_parent_zone_id',
    'regionDisplayId' => 'inverter_route_region_display',
    'routesWindowKey' => 'inverterFormRoutes',
    'routes' => $parentZoneRoutes ?? [],
])

@include('partials.bind-searchable-hospital-dropdown-script', [
    'prefix' => 'inverter_hospital',
    'hiddenId' => 'hospital_id',
    'routeHiddenId' => 'route_parent_zone_id',
    'hintId' => 'inverter-hospital-hint',
    'hospitals' => $hospitals ?? [],
])
