@include('partials.bind-searchable-hospital-dropdown-script', [
    'prefix' => 'tank_hospital',
    'hiddenId' => 'hospital_id',
    'hintId' => 'tank-hospital-hint',
    'hospitals' => $hospitals ?? [],
    'standalone' => true,
])
