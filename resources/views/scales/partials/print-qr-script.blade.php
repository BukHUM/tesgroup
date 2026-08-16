@include('partials.equipment-print-qr-script', [
    'modalId' => 'scale-print-qr-modal',
    'formId' => 'scale-print-qr-form',
    'routeHiddenId' => 'scale_print_route_id',
    'hospitalSelectId' => 'scale_print_hospital_id',
    'hospitalHintId' => 'scale-print-hospital-hint',
    'submitBtnId' => 'scale-print-qr-submit',
    'openBtnId' => 'scale-print-qr-open-btn',
    'routePrefix' => 'scale_print_route',
    'routesWindowKey' => 'scalePrintRoutes',
    'dismissSelector' => '[data-dismiss-scale-print-qr]',
    'parentZoneRoutes' => $parentZoneRoutes,
    'hospitalsForPrint' => $hospitalsForPrint ?? [],
])
