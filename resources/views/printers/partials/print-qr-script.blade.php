@include('partials.equipment-print-qr-script', [
    'modalId' => 'printer-print-qr-modal',
    'formId' => 'printer-print-qr-form',
    'routeHiddenId' => 'printer_print_route_id',
    'hospitalSelectId' => 'printer_print_hospital_id',
    'hospitalHintId' => 'printer-print-hospital-hint',
    'submitBtnId' => 'printer-print-qr-submit',
    'openBtnId' => 'printer-print-qr-open-btn',
    'routePrefix' => 'printer_print_route',
    'routesWindowKey' => 'printerPrintRoutes',
    'dismissSelector' => '[data-dismiss-printer-print-qr]',
    'parentZoneRoutes' => $parentZoneRoutes,
    'hospitalsForPrint' => $hospitalsForPrint ?? [],
])
