@include('partials.bind-searchable-hospital-dropdown-script', [
    'prefix' => 'inverter_hospital',
    'hiddenId' => 'hospital_id',
    'hintId' => 'inverter-hospital-hint',
    'hospitals' => $hospitals ?? [],
    'standalone' => true,
])
