@include('partials.bind-searchable-route-dropdown-script', [
    'prefix' => 'tank_route',
    'hiddenId' => 'route_parent_zone_id',
    'regionDisplayId' => 'tank_route_region_display',
    'routesWindowKey' => 'tankFormRoutes',
    'routes' => $parentZoneRoutes ?? [],
])

@include('partials.bind-searchable-hospital-dropdown-script', [
    'prefix' => 'tank_hospital',
    'hiddenId' => 'hospital_id',
    'routeHiddenId' => 'route_parent_zone_id',
    'hintId' => 'tank-hospital-hint',
    'hospitals' => $hospitals ?? [],
])
