@include('partials.equipment-print-qr-script', [
    'modalId' => 'tank-print-qr-modal',
    'formId' => 'tank-print-qr-form',
    'routeHiddenId' => 'tank_print_route_id',
    'hospitalSelectId' => 'tank_print_hospital_id',
    'hospitalHintId' => 'tank-print-hospital-hint',
    'submitBtnId' => 'tank-print-qr-submit',
    'openBtnId' => 'tank-print-qr-open-btn',
    'routePrefix' => 'tank_print_route',
    'routesWindowKey' => 'tankPrintRoutes',
    'dismissSelector' => '[data-dismiss-tank-print-qr]',
    'parentZoneRoutes' => $parentZoneRoutes,
    'hospitalsForPrint' => $hospitalsForPrint ?? [],
])
