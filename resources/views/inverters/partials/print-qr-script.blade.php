@include('partials.equipment-print-qr-script', [
    'modalId' => 'inverter-print-qr-modal',
    'formId' => 'inverter-print-qr-form',
    'routeHiddenId' => 'inverter_print_route_id',
    'hospitalSelectId' => 'inverter_print_hospital_id',
    'hospitalHintId' => 'inverter-print-hospital-hint',
    'submitBtnId' => 'inverter-print-qr-submit',
    'openBtnId' => 'inverter-print-qr-open-btn',
    'routePrefix' => 'inverter_print_route',
    'routesWindowKey' => 'inverterPrintRoutes',
    'dismissSelector' => '[data-dismiss-inverter-print-qr]',
    'parentZoneRoutes' => $parentZoneRoutes,
    'hospitalsForPrint' => $hospitalsForPrint ?? [],
])
