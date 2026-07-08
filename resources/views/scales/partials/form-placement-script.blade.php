@include('partials.bind-searchable-hospital-dropdown-script', [
    'prefix' => 'scale_hospital',
    'hiddenId' => 'hospital_id',
    'hintId' => 'scale-hospital-hint',
    'hospitals' => $hospitals ?? [],
    'standalone' => true,
])
