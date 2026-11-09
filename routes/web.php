<?php

use App\Http\Controllers\Api\AuthController as ApiAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MfaChallengeController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\CollectionCancelRequestController;
use App\Http\Controllers\CollectionSatisfactionController;
use App\Http\Controllers\CollectionWeightReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FactoryController;
use App\Http\Controllers\FactoryVisitController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\HospitalController;
use App\Http\Controllers\HospitalLineIdSummaryController;
use App\Http\Controllers\HospitalTypeController;
use App\Http\Controllers\InverterController;
use App\Http\Controllers\LineMessageLogController;
use App\Http\Controllers\MapTileController;
use App\Http\Controllers\MobileDeviceSummaryController;
use App\Http\Controllers\MobilePrivacyController;
use App\Http\Controllers\MyNotificationPreferencesController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ParentZoneController;
use App\Http\Controllers\Portal\HospitalPortalAccessController;
use App\Http\Controllers\PrinterController;
use App\Http\Controllers\PublicSurveyController;
use App\Http\Controllers\PublicTrackController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ScaleController;
use App\Http\Controllers\Settings\BillingRuleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SettingsMobileController;
use App\Http\Controllers\SettingsNotificationController;
use App\Http\Controllers\SettingsScriptController;
use App\Http\Controllers\SettingsThailandProvinceController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SystemHealthController;
use App\Http\Controllers\TankChangeRequestController;
use App\Http\Controllers\TankController;
use App\Http\Controllers\TorChorDocumentController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransferHubController;
use App\Http\Controllers\UserAvatarController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WasteTypeController;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ติดตามรถเก็บขน — ลูกค้าเปิดจากลิงก์ LINE (ไม่ต้อง login)
Route::get('/track/{token}', [PublicTrackController::class, 'show'])
    ->where('token', '[A-Za-z0-9]+')
    ->name('track.show');
Route::get('/api/public/track/{token}', [PublicTrackController::class, 'json'])
    ->where('token', '[A-Za-z0-9]+')
    ->name('track.api');
Route::get('/tiles/{z}/{x}/{y}.png', [MapTileController::class, 'show'])
    ->where(['z' => '[0-9]+', 'x' => '[0-9]+', 'y' => '[0-9]+'])
    ->name('tiles.show');

Route::get('/survey/{token}', [PublicSurveyController::class, 'show'])
    ->where('token', '[A-Za-z0-9]+')
    ->name('survey.show');
// POST ไป path เดียวกับหน้า show — ลดปัญหา proxy/CDN redirect POST /api/... → GET
Route::post('/survey/{token}', [PublicSurveyController::class, 'store'])
    ->where('token', '[A-Za-z0-9]+')
    ->name('survey.submit');

// นโยบายความเป็นส่วนตัวแอปมือถือ — สาธารณะ (Google Play / ลิงก์ในแอป)
Route::get('/mobile/privacy', [MobilePrivacyController::class, 'show'])
    ->name('mobile.privacy');

// รูปพนักงานสำหรับแอปมือถือ (signed URL — ไม่ใช้ Sanctum, ไม่ผ่าน api middleware)
Route::get('/api/user-avatar/{user}', [ApiAuthController::class, 'signedUserAvatar'])
    ->middleware('signed')
    ->name('api.user.avatar');

require __DIR__.'/portal.php';

Route::get('/', function () {
    if (Auth::check()) {
        return redirect(Auth::user()->defaultWebHome());
    }

    return view('welcome');
});

// Authentication Routes
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
Route::get('/mfa/challenge', [MfaChallengeController::class, 'show'])->name('mfa.challenge');
Route::post('/mfa/challenge', [MfaChallengeController::class, 'verify'])
    ->middleware('throttle:login')
    ->name('mfa.challenge.verify');

require __DIR__.'/preferences.php';

// Protected Routes (require authentication)
Route::middleware(['auth'])->group(function () {
    Route::get('/two-factor', [TwoFactorController::class, 'show'])->name('two-factor.show');
    Route::post('/two-factor/start', [TwoFactorController::class, 'start'])->name('two-factor.start');
    Route::post('/two-factor/confirm', [TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
    Route::post('/two-factor/disable', [TwoFactorController::class, 'disable'])->name('two-factor.disable');
    Route::post('/two-factor/recovery', [TwoFactorController::class, 'regenerateRecovery'])->name('two-factor.recovery');

    Route::get('/api/global-search', [GlobalSearchController::class, 'search'])->name('api.global-search');
    Route::get('/search', [GlobalSearchController::class, 'index'])->name('search.index');

    Route::get('/hospitals/search', [HospitalController::class, 'search'])->middleware('web.permission:hospitals')->name('hospitals.search');
    Route::get('/factories/search', [FactoryController::class, 'search'])->middleware('web.permission:factories')->name('factories.search');
    Route::get('/waste-types/search', [WasteTypeController::class, 'search'])->middleware('web.permission:waste_types')->name('waste-types.search');
    Route::get('/users/search', [UserController::class, 'search'])->middleware('web.permission:users')->name('users.search');
    Route::get('/suppliers/search', [SupplierController::class, 'search'])->middleware('web.permission:suppliers')->name('suppliers.search');
    Route::get('/vehicles/search', [CarController::class, 'search'])->middleware('web.permission:cars')->name('vehicles.search');
    Route::get('/transactions/search', [TransactionController::class, 'search'])->middleware('web.permission:transactions')->name('transactions.search');

    Route::middleware(['web.permission:dashboard'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/dashboard/view', [DashboardController::class, 'setView'])->name('dashboard.set-view');
        Route::get('/dashboard/online-users/detail', [DashboardController::class, 'onlineUsersDetail'])->name('dashboard.online-users.detail');
        Route::get('/dashboard/online-users', [DashboardController::class, 'onlineUsers'])->name('dashboard.online-users');
        Route::post('/dashboard/clear-cache', [DashboardController::class, 'clearCache'])->name('dashboard.clear-cache');
    });

    Route::middleware(['web.permission:users,user'])->group(function () {
        Route::get('users/device-registration-requests', [UserController::class, 'deviceRegistrationRequests'])->name('users.device-registration-requests');
        Route::get('users/mobile-devices', [MobileDeviceSummaryController::class, 'index'])->name('users.mobile-devices');
        Route::post('users/device-registration-requests/{deviceRegistrationRequest}/approve', [UserController::class, 'approveDeviceRegistrationRequest'])->name('users.device-registration-requests.approve');
        Route::post('users/device-registration-requests/{deviceRegistrationRequest}/reject', [UserController::class, 'rejectDeviceRegistrationRequest'])->name('users.device-registration-requests.reject');
        Route::get('users/export', [UserController::class, 'export'])->name('users.export');
        Route::post('users/import/preview', [UserController::class, 'importPreview'])->name('users.import.preview');
        Route::post('users/import', [UserController::class, 'import'])->name('users.import');
        Route::get('users/print-qr-pdf', [UserController::class, 'printQrPdf'])->name('users.print-qr-pdf');
        Route::post('users/bulk-action', [UserController::class, 'bulkAction'])->name('users.bulk-action');
        Route::get('users/{user}/avatar-image', [UserAvatarController::class, 'show'])->name('users.avatar.show');
        Route::post('users/{user}/generate-qr', [UserController::class, 'generateQR'])->name('users.generate-qr');
        Route::post('users/{user}/clear-mobile-device', [UserController::class, 'clearMobileDevice'])->name('users.clear-mobile-device');
        Route::post('users/{user}/rotate-qr', [UserController::class, 'rotateQR'])->name('users.rotate-qr');
        Route::post('users/{user}/print-qr', [UserController::class, 'printQR'])->name('users.print-qr');
        Route::resource('users', UserController::class);
        Route::post('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
    });

    Route::middleware(['web.permission:roles'])->group(function () {
        Route::get('roles/export', [RoleController::class, 'export'])->name('roles.export');
        Route::post('roles/bulk-action', [RoleController::class, 'bulkAction'])->name('roles.bulk-action');
        Route::get('roles/{role}/members', [RoleController::class, 'members'])->name('roles.members');
        Route::resource('roles', RoleController::class)->except(['show']);
    });

    Route::middleware(['web.permission:suppliers'])->group(function () {
        Route::get('suppliers/export', [SupplierController::class, 'export'])->name('suppliers.export');
        Route::post('suppliers/bulk-action', [SupplierController::class, 'bulkAction'])->name('suppliers.bulk-action');
        Route::resource('suppliers', SupplierController::class);
        Route::post('/suppliers/{supplier}/toggle-status', [SupplierController::class, 'toggleStatus'])->name('suppliers.toggle-status');
    });

    Route::middleware(['web.permission:hospitals'])->group(function () {
        Route::get('/line-message-log', [LineMessageLogController::class, 'index'])->name('line-message-log.index');
        Route::get('hospitals/line-ids', [HospitalLineIdSummaryController::class, 'index'])->name('hospitals.line-ids');
        Route::get('hospitals/export', [HospitalController::class, 'export'])->name('hospitals.export');
        Route::get('hospitals/export-factory-mapping', [HospitalController::class, 'exportFactoryMapping'])->name('hospitals.export-factory-mapping');
        Route::post('hospitals/import-factory-mapping/preview', [HospitalController::class, 'importFactoryMappingPreview'])->name('hospitals.import-factory-mapping.preview');
        Route::post('hospitals/import-factory-mapping', [HospitalController::class, 'importFactoryMapping'])->name('hospitals.import-factory-mapping');
        Route::post('hospitals/bulk-action', [HospitalController::class, 'bulkAction'])->name('hospitals.bulk-action');
        Route::post('hospitals/routes/ajax', [HospitalController::class, 'ajaxStoreRoute'])->name('hospitals.routes.ajax-store');
        Route::post('hospitals/types/ajax', [HospitalController::class, 'ajaxStoreHospitalType'])->name('hospitals.types.ajax-store');
        Route::get('hospitals/line-pending-links', [HospitalController::class, 'refreshLinePendingLinks'])->name('hospitals.line-pending-links');
        Route::get('hospitals/{hospital}/line-pending-links', [HospitalController::class, 'refreshLinePendingLinks'])->name('hospitals.line-pending-links.hospital');
        Route::post('hospitals/{hospital}/line-recipients', [HospitalController::class, 'storeLineRecipient'])->name('hospitals.line-recipients.store');
        Route::delete('hospitals/{hospital}/line-recipients/{recipient}', [HospitalController::class, 'destroyLineRecipient'])->name('hospitals.line-recipients.destroy');
        Route::get('hospitals/{hospital}/portal-access', [HospitalPortalAccessController::class, 'index'])->name('hospitals.portal-access.index');
        Route::post('hospitals/{hospital}/portal-access', [HospitalPortalAccessController::class, 'store'])->name('hospitals.portal-access.store');
        Route::delete('hospitals/{hospital}/portal-access/{portalAccess}', [HospitalPortalAccessController::class, 'destroy'])->name('hospitals.portal-access.destroy');
        Route::post('hospitals/{hospital}/portal-access/{portalAccess}/toggle', [HospitalPortalAccessController::class, 'toggle'])->name('hospitals.portal-access.toggle');
        Route::post('hospitals/{hospital}/line-test-push', [HospitalController::class, 'testLinePush'])->name('hospitals.line-test-push');
        Route::get('hospitals/{hospital}/contract-document', [HospitalController::class, 'downloadContractDocument'])->name('hospitals.contract-document');
        Route::get('hospitals/{hospital}/collection-jobs', [HospitalController::class, 'collectionJobs'])->name('hospitals.collection-jobs');
        Route::get('hospitals/geocode/search', [HospitalController::class, 'geocodeSearch'])->name('hospitals.geocode-search');
        Route::get('hospitals/map-url/resolve', [HospitalController::class, 'resolveMapUrl'])->name('hospitals.resolve-map-url');
        Route::get('hospitals/coordinates/resolve-region', [HospitalController::class, 'resolveRegionFromCoordinates'])->name('hospitals.resolve-region-from-coords');
        Route::get('hospitals/coordinates/reverse-geocode', [HospitalController::class, 'reverseGeocodeAddress'])->name('hospitals.reverse-geocode');
        Route::post('hospital-types/bulk-action', [HospitalTypeController::class, 'bulkAction'])->name('hospital-types.bulk-action');
        Route::resource('hospital-types', HospitalTypeController::class);
        Route::get('hospitals/billing-rules', [BillingRuleController::class, 'index'])->name('hospitals.billing-rules.index');
        Route::get('hospitals/billing-rules/create', [BillingRuleController::class, 'create'])->name('hospitals.billing-rules.create');
        Route::post('hospitals/billing-rules', [BillingRuleController::class, 'store'])->name('hospitals.billing-rules.store');
        Route::get('hospitals/billing-rules/{billing_rule}/edit', [BillingRuleController::class, 'edit'])->name('hospitals.billing-rules.edit');
        Route::put('hospitals/billing-rules/{billing_rule}', [BillingRuleController::class, 'update'])->name('hospitals.billing-rules.update');
        Route::delete('hospitals/billing-rules/{billing_rule}', [BillingRuleController::class, 'destroy'])->name('hospitals.billing-rules.destroy');
        Route::resource('hospitals', HospitalController::class);
    });

    Route::middleware(['web.permission:factories'])->group(function () {
        Route::get('factories/export', [FactoryController::class, 'export'])->name('factories.export');
        Route::post('factories/bulk-action', [FactoryController::class, 'bulkAction'])->name('factories.bulk-action');
        Route::resource('factories', FactoryController::class);
    });

    Route::middleware(['web.permission:waste_types'])->group(function () {
        Route::get('waste-types/export', [WasteTypeController::class, 'export'])->name('waste-types.export');
        Route::post('waste-types/bulk-action', [WasteTypeController::class, 'bulkAction'])->name('waste-types.bulk-action');
        Route::resource('waste-types', WasteTypeController::class);
    });

    Route::middleware(['web.permission:transactions'])->group(function () {
        Route::post('/transactions/{transaction}/start-departure', [TransactionController::class, 'startDeparture'])->name('transactions.start-departure');
        Route::get('/transactions/{transaction}/series-edit-preview', [TransactionController::class, 'seriesEditPreview'])->name('transactions.series-edit-preview');
        Route::get('/transactions/recurrence-series/{seriesId}', [TransactionController::class, 'recurrenceSeries'])->name('transactions.recurrence-series');
        Route::post('/transactions/recurrence-series/{seriesId}/extend', [TransactionController::class, 'extendRecurrenceSeries'])->name('transactions.recurrence-series.extend');
        Route::post('/transactions/{transaction}/check-in', [TransactionController::class, 'checkIn'])->name('transactions.check-in');
        Route::post('/transactions/{transaction}/hospital-check-out', [TransactionController::class, 'hospitalCheckOut'])->name('transactions.hospital-check-out');
        Route::post('/transactions/{transaction}/factory-complete', [TransactionController::class, 'factoryComplete'])->name('transactions.factory-complete');
        Route::post('/transactions/{transaction}/mark-complete', [TransactionController::class, 'markComplete'])->name('transactions.mark-complete');
        Route::post('/transactions/bulk-status', [TransactionController::class, 'bulkStatusAction'])->name('transactions.bulk-status');
        Route::post('/transactions/resolve-backlog', [TransactionController::class, 'resolveBacklogAction'])->name('transactions.resolve-backlog');
        Route::get('/transactions/day-crew', [TransactionController::class, 'dayCrewLookup'])->name('transactions.day-crew');
        Route::get('/transactions/day-hospitals', [TransactionController::class, 'dayHospitalsLookup'])->name('transactions.day-hospitals');
        Route::get('/transactions/day-personnel', [TransactionController::class, 'dayPersonnelLookup'])->name('transactions.day-personnel');
        Route::get('/transactions/personnel-directory', [TransactionController::class, 'personnelDirectoryLookup'])->name('transactions.personnel-directory');
        Route::resource('transactions', TransactionController::class);
        Route::get('/transactions/{transaction}/tor-chor.pdf', [TorChorDocumentController::class, 'pdfAll'])
            ->name('transactions.tor-chor.all');
        Route::get('/transactions/{transaction}/tor-chor/{doc}.pdf', [TorChorDocumentController::class, 'pdf'])
            ->where('doc', 'doc011|doc012|doc02|doc03|doc04|doc05')
            ->name('transactions.tor-chor.pdf');
        Route::get('/transactions/{transaction}/weight-receipt.pdf', [TorChorDocumentController::class, 'weightReceipt'])
            ->name('transactions.weight-receipt.pdf');
        Route::get('/transactions/{transaction}/thermal-slip', [TorChorDocumentController::class, 'thermalSlip'])
            ->name('transactions.thermal-slip');
        Route::get('/transactions/{transaction}/thermal-slip/image', [TorChorDocumentController::class, 'thermalSlipImage'])
            ->name('transactions.thermal-slip.image');
        Route::get('/transactions/{transaction}/thermal-slip/download', [TorChorDocumentController::class, 'thermalSlipDownload'])
            ->name('transactions.thermal-slip.download');
        Route::post('/transactions/{transaction}/request-edit', [TransactionController::class, 'requestEdit'])->name('transactions.request-edit');
        Route::post('/transactions/{transaction}/approve-edit', [TransactionController::class, 'approveEdit'])->name('transactions.approve-edit');
        Route::post('/transactions/{transaction}/complete-edit', [TransactionController::class, 'completeEdit'])->name('transactions.complete-edit');
        Route::post('/transactions/{transaction}/details', [TransactionController::class, 'addDetail'])->name('transactions.add-detail');
        Route::put('/transactions/{transaction}/details/{detail}', [TransactionController::class, 'updateDetail'])->name('transactions.update-detail');
        Route::delete('/transactions/{transaction}/details/{detail}', [TransactionController::class, 'deleteDetail'])->name('transactions.delete-detail');
        Route::post('/transactions/{transaction}/signatures', [TransactionController::class, 'addSignature'])->name('transactions.add-signature');
        Route::get('/collection-satisfaction', [CollectionSatisfactionController::class, 'index'])
            ->name('collection-satisfaction.index');
        Route::get('/collection-satisfaction/export', [CollectionSatisfactionController::class, 'export'])
            ->name('collection-satisfaction.export');

        Route::get('/collection-cancel-requests', [CollectionCancelRequestController::class, 'index'])
            ->name('collection-cancel-requests.index');
        Route::post('/collection-cancel-requests/{collectionCancelRequest}/approve', [CollectionCancelRequestController::class, 'approve'])
            ->name('collection-cancel-requests.approve');
        Route::post('/collection-cancel-requests/{collectionCancelRequest}/reject', [CollectionCancelRequestController::class, 'reject'])
            ->name('collection-cancel-requests.reject');

        Route::prefix('factory-visits')->name('factory-visits.')->group(function () {
            Route::get('/', [FactoryVisitController::class, 'index'])->name('index');
            Route::get('/truck/{car}', [FactoryVisitController::class, 'truck'])->whereNumber('car')->name('truck');
            Route::post('/truck/{car}/check-in-at-factory', [FactoryVisitController::class, 'checkInAtFactory'])->whereNumber('car')->name('check-in-at-factory');
            Route::post('/truck/{car}/weigh-complete', [FactoryVisitController::class, 'completeWeighingFromTruck'])->whereNumber('car')->name('weigh-complete');
            Route::post('/truck/{car}/weigh', [FactoryVisitController::class, 'startWeighing'])->whereNumber('car')->name('start-weighing');
            Route::get('/{visit}', [FactoryVisitController::class, 'show'])->whereNumber('visit')->name('show');
            Route::post('/{visit}/approve', [FactoryVisitController::class, 'approve'])->whereNumber('visit')->name('approve');
            Route::post('/{visit}/reopen/{transaction}', [FactoryVisitController::class, 'reopenForEdit'])
                ->whereNumber(['visit', 'transaction'])
                ->name('reopen-for-edit');
            Route::post('/{visit}/cargo-weights/{transaction}', [FactoryVisitController::class, 'updateCargoWeights'])
                ->whereNumber(['visit', 'transaction'])
                ->name('update-cargo-weights');
            Route::post('/{visit}/weigh-gross', [FactoryVisitController::class, 'weighGross'])->whereNumber('visit')->name('weigh-gross');
            Route::post('/{visit}/weigh-tare', [FactoryVisitController::class, 'weighTare'])->whereNumber('visit')->name('weigh-tare');
            Route::post('/{visit}/mark-unloaded', [FactoryVisitController::class, 'markUnloaded'])->whereNumber('visit')->name('mark-unloaded');
        });

        Route::prefix('transfer-hub')->name('transfer-hub.')->group(function () {
            Route::get('/yard', [TransferHubController::class, 'yardQueue'])->name('yard');
            Route::get('/shipments', [TransferHubController::class, 'shipments'])->name('shipments');
            Route::get('/schedule', [TransferHubController::class, 'schedule'])->name('schedule');
            Route::get('/shipments/create', [TransferHubController::class, 'createShipmentForm'])->name('shipments.create');
            Route::post('/shipments/create', [TransferHubController::class, 'storeShipmentWithItems'])->name('shipments.create.store');
            Route::get('/shipments/{shipment}', [TransferHubController::class, 'showShipment'])->whereNumber('shipment')->name('shipments.show');
            Route::post('/shipments', [TransferHubController::class, 'storeShipment'])->name('shipments.store');
            Route::post('/shipments/{shipment}/items', [TransferHubController::class, 'addShipmentItems'])->whereNumber('shipment')->name('shipments.items.store');
            Route::post('/shipments/{shipment}', [TransferHubController::class, 'updateShipment'])->whereNumber('shipment')->name('shipments.update');
            Route::post('/receive/{transaction}', [TransferHubController::class, 'receive'])->whereNumber('transaction')->name('receive');
            Route::post('/loads', [TransferHubController::class, 'storeLoad'])->name('loads.store');
            Route::post('/transactions/{transaction}/forward', [TransferHubController::class, 'forward'])->whereNumber('transaction')->name('forward');
            Route::post('/forward-batch', [TransferHubController::class, 'forwardBatch'])->name('forward-batch');
            Route::get('/report', [TransferHubController::class, 'report'])->name('report');
        });
    });

    Route::middleware(['web.permission:cars,car'])->group(function () {
        Route::get('/vehicles/export', [CarController::class, 'export'])->name('vehicles.export');
        Route::post('/vehicles/import/preview', [CarController::class, 'importPreview'])->name('vehicles.import.preview');
        Route::post('/vehicles/import', [CarController::class, 'import'])->name('vehicles.import');
        Route::get('/vehicles/print-qr-pdf', [CarController::class, 'printQrPdf'])->name('vehicles.print-qr-pdf');
        Route::post('/vehicles/bulk-vehicle-kind', [CarController::class, 'bulkVehicleKind'])->name('vehicles.bulk-vehicle-kind');
        Route::resource('vehicles', CarController::class)->parameters(['vehicles' => 'car']);
        Route::post('/vehicles/{car}/toggle-status', [CarController::class, 'toggleStatus'])->name('vehicles.toggle-status');
        Route::delete('/vehicles/{id}', [CarController::class, 'destroy'])->name('vehicles.destroy.explicit');
    });

    Route::middleware(['web.permission:tanks'])->group(function () {
        Route::get('/tanks/search', [TankController::class, 'searchSuggestions'])->name('tanks.search');
        Route::get('/tanks/print-qr-pdf', [TankController::class, 'printQrPdf'])->name('tanks.print-qr-pdf');
        Route::get('/tanks/generate-code', [TankController::class, 'generateTankCode'])->name('tanks.generate-code');
        Route::post('/tanks/materials/ajax', [TankController::class, 'ajaxStoreMaterial'])->name('tanks.materials.ajax-store');
        Route::post('/tanks/colors/ajax', [TankController::class, 'ajaxStoreColor'])->name('tanks.colors.ajax-store');
        Route::resource('tanks', TankController::class);
        Route::post('/tanks/{tank}/generate-qr', [TankController::class, 'generateQR'])->name('tanks.generate-qr');
        Route::post('/tanks/{tank}/print-qr', [TankController::class, 'printQR'])->name('tanks.print-qr');
        Route::get('/tank-change-requests', [TankChangeRequestController::class, 'index'])->name('tank-change-requests.index');
        Route::post('/tank-change-requests/{tankChangeRequest}/approve', [TankChangeRequestController::class, 'approve'])->name('tank-change-requests.approve');
        Route::post('/tank-change-requests/{tankChangeRequest}/reject', [TankChangeRequestController::class, 'reject'])->name('tank-change-requests.reject');
    });

    Route::middleware(['web.permission:printers'])->group(function () {
        Route::get('/printers/search', [PrinterController::class, 'searchSuggestions'])->name('printers.search');
        Route::get('/printers/print-qr-pdf', [PrinterController::class, 'printQrPdf'])->name('printers.print-qr-pdf');
        Route::get('/printers/generate-qr-code', [PrinterController::class, 'generateQrCode'])->name('printers.generate-qr-code');
        Route::resource('printers', PrinterController::class);
        Route::post('/printers/{printer}/generate-qr', [PrinterController::class, 'generateQR'])->name('printers.generate-qr');
        Route::post('/printers/{printer}/print-qr', [PrinterController::class, 'printQR'])->name('printers.print-qr');
    });

    Route::middleware(['web.permission:scales'])->group(function () {
        Route::get('/scales/search', [ScaleController::class, 'searchSuggestions'])->name('scales.search');
        Route::get('/scales/print-qr-pdf', [ScaleController::class, 'printQrPdf'])->name('scales.print-qr-pdf');
        Route::get('/scales/generate-qr-code', [ScaleController::class, 'generateQrCode'])->name('scales.generate-qr-code');
        Route::resource('scales', ScaleController::class);
        Route::post('/scales/{scale}/generate-qr', [ScaleController::class, 'generateQR'])->name('scales.generate-qr');
        Route::post('/scales/{scale}/print-qr', [ScaleController::class, 'printQR'])->name('scales.print-qr');
    });

    Route::middleware(['web.permission:inverters'])->group(function () {
        Route::get('/inverters/search', [InverterController::class, 'searchSuggestions'])->name('inverters.search');
        Route::get('/inverters/print-qr-pdf', [InverterController::class, 'printQrPdf'])->name('inverters.print-qr-pdf');
        Route::get('/inverters/generate-qr-code', [InverterController::class, 'generateQrCode'])->name('inverters.generate-qr-code');
        Route::resource('inverters', InverterController::class);
        Route::post('/inverters/{inverter}/generate-qr', [InverterController::class, 'generateQR'])->name('inverters.generate-qr');
        Route::post('/inverters/{inverter}/print-qr', [InverterController::class, 'printQR'])->name('inverters.print-qr');
    });

    Route::middleware(['web.permission:parent_zones'])->group(function () {
        Route::get('parent-zones', [ParentZoneController::class, 'index'])->name('parent-zones.index');
        Route::get('parent-zones/regions/export', [ParentZoneController::class, 'regionsExport'])->name('parent-zones.regions.export');
        Route::post('parent-zones/regions/bulk-action', [ParentZoneController::class, 'regionsBulkAction'])->name('parent-zones.regions.bulk-action');
        Route::get('parent-zones/routes/export', [ParentZoneController::class, 'routesExport'])->name('parent-zones.routes.export');
        Route::post('parent-zones/routes/bulk-action', [ParentZoneController::class, 'routesBulkAction'])->name('parent-zones.routes.bulk-action');
        Route::get('parent-zones/regions', [ParentZoneController::class, 'regionsIndex'])->name('parent-zones.regions.index');
        Route::get('parent-zones/regions/create', [ParentZoneController::class, 'regionsCreate'])->name('parent-zones.regions.create');
        Route::post('parent-zones/regions', [ParentZoneController::class, 'regionsStore'])->name('parent-zones.regions.store');
        Route::get('parent-zones/routes', [ParentZoneController::class, 'routesIndex'])->name('parent-zones.routes.index');
        Route::get('parent-zones/routes/create', [ParentZoneController::class, 'routesCreate'])->name('parent-zones.routes.create');
        Route::post('parent-zones/routes', [ParentZoneController::class, 'routesStore'])->name('parent-zones.routes.store');
        Route::get('parent-zones/provinces', [SettingsThailandProvinceController::class, 'index'])->name('parent-zones.provinces.index');
        Route::post('parent-zones/provinces', [SettingsThailandProvinceController::class, 'store'])->name('parent-zones.provinces.store');
        Route::post('parent-zones/provinces/sync', [SettingsThailandProvinceController::class, 'syncFromConfig'])->name('parent-zones.provinces.sync');
        Route::put('parent-zones/provinces/{thailandProvince}', [SettingsThailandProvinceController::class, 'update'])->name('parent-zones.provinces.update');
        Route::delete('parent-zones/provinces/{thailandProvince}', [SettingsThailandProvinceController::class, 'destroy'])->name('parent-zones.provinces.destroy');
        Route::put('parent-zones/{parentZone}/staff', [ParentZoneController::class, 'syncRouteStaff'])->name('parent-zones.assign-staff');
        Route::put('parent-zones/{parentZone}/hospitals', [ParentZoneController::class, 'syncRouteHospitals'])->name('parent-zones.assign-hospitals');
        Route::put('parent-zones/{parentZone}/factories', [ParentZoneController::class, 'syncRouteFactories'])->name('parent-zones.assign-factories');
        Route::resource('parent-zones', ParentZoneController::class)->only(['show', 'edit', 'update', 'destroy']);
    });

    Route::middleware(['web.permission:reports'])->group(function () {
        Route::get('/reports/filter-options', [ReportController::class, 'filterOptions'])->name('reports.filter-options');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/daily', [ReportController::class, 'dailyReport'])->name('reports.daily');
        Route::get('/reports/monthly', [ReportController::class, 'monthlyReport'])->name('reports.monthly');
        Route::get('/reports/waste-type', [ReportController::class, 'wasteTypeReport'])->name('reports.waste-type');
        Route::get('/reports/performance', [ReportController::class, 'performanceReport'])->name('reports.performance');
        Route::get('/reports/checkin-location', [ReportController::class, 'checkinLocationReport'])->name('reports.checkin-location');
        Route::get('/reports/export', [ReportController::class, 'exportReport'])->name('reports.export');
        Route::get('/reports/collection-weights', [CollectionWeightReportController::class, 'index'])->name('reports.collection-weights');
        Route::get('/reports/collection-weights/export', [CollectionWeightReportController::class, 'export'])->name('reports.collection-weights.export');
        Route::get('/reports/collection-weights/export-pdf', [CollectionWeightReportController::class, 'exportPdf'])->name('reports.collection-weights.export-pdf');
        Route::get('/reports/tor-chor', [TorChorDocumentController::class, 'index'])->name('reports.tor-chor');
    });

    Route::prefix('feedback')->name('feedback.')->group(function () {
        Route::middleware(['web.permission:feedback_tickets'])->group(function () {
            Route::get('/admin', [FeedbackController::class, 'adminIndex'])->name('admin.index');
            Route::post('/admin/merge', [FeedbackController::class, 'merge'])->name('admin.merge');
            Route::get('/admin/{ticket}/edit', [FeedbackController::class, 'adminEdit'])->name('admin.edit')->whereNumber('ticket');
            Route::put('/admin/{ticket}', [FeedbackController::class, 'adminUpdate'])->name('admin.update')->whereNumber('ticket');
            Route::post('/admin/{ticket}/close', [FeedbackController::class, 'close'])->name('admin.close')->whereNumber('ticket');
            Route::post('/admin/bulk-destroy', [FeedbackController::class, 'destroyBulk'])->name('admin.destroy-bulk');
            Route::delete('/admin/{ticket}', [FeedbackController::class, 'destroy'])->name('admin.destroy')->whereNumber('ticket');
        });
        Route::middleware(['web.permission:feedback'])->group(function () {
            Route::get('/mine', [FeedbackController::class, 'mine'])->name('mine');
            Route::get('/create', [FeedbackController::class, 'create'])->name('create');
            Route::get('/store-check', [FeedbackController::class, 'storeCheck'])->name('store-check');
            Route::get('/', fn () => redirect()->route('feedback.mine'))->name('index');
            Route::post('/store', [FeedbackController::class, 'store'])->name('store');
            Route::post('/', [FeedbackController::class, 'store']);
        });
        // ดู/ตอบกลับ — ตรวจสิทธิ์ด้วย Policy (ผู้แจ้งหรือแอดมิน)
        Route::get('/attachments/{attachment}/download', [FeedbackController::class, 'downloadAttachment'])->name('attachments.download');
        Route::delete('/attachments/{attachment}', [FeedbackController::class, 'destroyAttachment'])->name('attachments.destroy');
        Route::get('/{ticket}/reply-check', [FeedbackController::class, 'replyCheck'])->name('reply-check')->whereNumber('ticket');
        // POST ไป path เดียวกับหน้า show — ลดปัญหา proxy/CDN redirect POST /reply → GET
        Route::post('/{ticket}', [FeedbackController::class, 'reply'])->name('reply')->whereNumber('ticket');
        Route::post('/{ticket}/reply', [FeedbackController::class, 'reply'])->whereNumber('ticket');
        Route::get('/{ticket}', [FeedbackController::class, 'show'])->name('show')->whereNumber('ticket');
    });

    Route::middleware(['web.permission.any:settings'])->group(function () {
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::redirect('/settings/thailand-provinces', '/parent-zones/provinces');
        Route::get('/settings/notifications', [SettingsNotificationController::class, 'index'])->name('settings.notifications.index');
        Route::post('/settings/notifications/import-env', [SettingsNotificationController::class, 'importFromEnv'])->name('settings.notifications.import-env');
        Route::post('/settings/notifications/line', [SettingsNotificationController::class, 'updateLine'])->name('settings.notifications.line');
        Route::post('/settings/notifications/line/test-push', [SettingsNotificationController::class, 'testLinePush'])->name('settings.notifications.line-test-push');
        Route::post('/settings/notifications/email', [SettingsNotificationController::class, 'updateEmail'])->name('settings.notifications.email');
        Route::post('/settings/notifications/email/test', [SettingsNotificationController::class, 'testEmail'])->name('settings.notifications.email-test');
        Route::post('/settings/notifications/email/test-connection', [SettingsNotificationController::class, 'testEmailConnection'])->name('settings.notifications.email-test-connection');
        Route::post('/settings/notifications/rules', [SettingsNotificationController::class, 'updateRules'])->name('settings.notifications.rules');
        Route::post('/settings/notifications/rules/preset', [SettingsNotificationController::class, 'applyRulesPreset'])->name('settings.notifications.rules-preset');
        Route::post('/settings/notifications/delivery-log-retention', [SettingsNotificationController::class, 'updateDeliveryLogRetention'])->name('settings.notifications.delivery-log-retention');
        Route::post('/settings/notifications/in-app-retention', [SettingsNotificationController::class, 'updateInAppRetention'])->name('settings.notifications.in-app-retention');
        Route::post('/settings/notifications/dispatcher-toggle', [SettingsNotificationController::class, 'updateDispatcherToggle'])->name('settings.notifications.dispatcher-toggle');
        Route::post('/settings/notifications', [SettingsController::class, 'updateNotifications'])->name('settings.notifications.legacy');
        Route::post('/settings/display', [SettingsController::class, 'updateDisplay'])->name('settings.display');
        Route::get('/settings/security', [SettingsController::class, 'security'])->name('settings.security');
        Route::post('/settings/security', [SettingsController::class, 'updateSecurity'])->name('settings.security.update');
        Route::get('/settings/export-data', [SettingsController::class, 'exportData'])->name('settings.export-data');
        Route::post('/settings/clear-data', [SettingsController::class, 'clearData'])->name('settings.clear-data');
        Route::get('/settings/backup', [SettingsController::class, 'backup'])->name('settings.backup');
        Route::post('/settings/backup/create', [SettingsController::class, 'createBackup'])->name('settings.backup.create');
        Route::post('/settings/backup/create/init', [SettingsController::class, 'createBackupInit'])->name('settings.backup.create.init');
        Route::post('/settings/backup/create/step', [SettingsController::class, 'createBackupStep'])->name('settings.backup.create.step');
        Route::get('/settings/backup/download/{filename}', [SettingsController::class, 'downloadBackup'])->name('settings.backup.download')->where('filename', 'backup_(database|files|all)_[0-9]{4}-[0-9]{2}-[0-9]{2}_[0-9]{2}-[0-9]{2}-[0-9]{2}\.zip');
        Route::get('/settings/backup/{filename}/contents', [SettingsController::class, 'backupContents'])->name('settings.backup.contents')->where('filename', 'backup_(database|files|all)_[0-9]{4}-[0-9]{2}-[0-9]{2}_[0-9]{2}-[0-9]{2}-[0-9]{2}\.zip');
        Route::get('/settings/backup/{filename}/file', [SettingsController::class, 'backupFilePreview'])->name('settings.backup.file')->where('filename', 'backup_(database|files|all)_[0-9]{4}-[0-9]{2}-[0-9]{2}_[0-9]{2}-[0-9]{2}-[0-9]{2}\.zip');
        Route::delete('/settings/backup/{filename}', [SettingsController::class, 'deleteBackup'])->name('settings.backup.delete')->where('filename', 'backup_(database|files|all)_[0-9]{4}-[0-9]{2}-[0-9]{2}_[0-9]{2}-[0-9]{2}-[0-9]{2}\.zip');
        Route::redirect('/settings/system-info', '/system-health#environment')->name('settings.system-info');
        Route::redirect('/settings/billing-rules', '/hospitals/billing-rules');
        Route::redirect('/settings/billing-rules/create', '/hospitals/billing-rules/create');
    });

    Route::middleware(['web.permission.any:audit_log,settings'])->group(function () {
        Route::get('/settings/audit-log', [SettingsController::class, 'auditLog'])->name('settings.audit-log');
        Route::get('/settings/audit-log/log-entry', [SettingsController::class, 'applicationLogEntry'])->name('settings.audit-log.log-entry');
        Route::get('/settings/audit-log/log-tail', [SettingsController::class, 'applicationLogTail'])->name('settings.audit-log.log-tail');
        Route::post('/settings/audit-log/log-auto-feedback', [SettingsController::class, 'updateLogAutoFeedback'])->name('settings.audit-log.log-auto-feedback');
        Route::post('/settings/audit-log/clear', [SettingsController::class, 'clearAuditLogs'])->name('settings.audit-log.clear');
        Route::post('/settings/audit-log/clear-app-log', [SettingsController::class, 'clearApplicationLogFile'])->name('settings.audit-log.clear-app-log');
        Route::post('/settings/audit-log/clear-all-app-logs', [SettingsController::class, 'clearAllApplicationLogFiles'])->name('settings.audit-log.clear-all-app-logs');
        Route::post('/settings/audit-log/retention', [SettingsController::class, 'updateAuditLogRetention'])->name('settings.audit-log.retention');
        Route::post('/settings/audit-log/app-log-retention', [SettingsController::class, 'updateApplicationLogRetention'])->name('settings.audit-log.app-log-retention');
    });

    Route::middleware(['web.permission.any:mobile_settings,maintenance,settings'])->group(function () {
        Route::get('/settings/mobile', [SettingsMobileController::class, 'index'])->name('settings.mobile.index');
        Route::post('/settings/mobile', [SettingsMobileController::class, 'update'])->name('settings.mobile.update');
    });

    // หน้า "บำรุงรักษาและสคริปต์" — หน้าเดียว 2 แท็บ กรองแท็บตามสิทธิ์ใน controller
    Route::middleware(['web.permission.any:maintenance,scripts,settings'])->group(function () {
        Route::get('/settings/maintenance', [SettingsController::class, 'systemTools'])->name('settings.maintenance');
    });

    Route::middleware(['web.permission.any:maintenance,settings'])->group(function () {
        Route::post('/settings/clear-cache', [SettingsController::class, 'clearCache'])->name('settings.clear-cache');
        Route::post('/settings/maintenance/optimize-clear', [SettingsController::class, 'optimizeClear'])->name('settings.maintenance.optimize-clear');
        Route::post('/settings/maintenance/queue-restart', [SettingsController::class, 'queueRestart'])->name('settings.maintenance.queue-restart');
        Route::post('/settings/maintenance/clear-logs', [SettingsController::class, 'clearLogs'])->name('settings.maintenance.clear-logs');
        Route::post('/settings/maintenance/archive-transactions', [SettingsController::class, 'archiveTransactions'])->name('settings.maintenance.archive-transactions');
        Route::post('/settings/maintenance/archive-transactions/start', [SettingsController::class, 'archiveTransactionsStart'])->name('settings.maintenance.archive-transactions-start');
        Route::post('/settings/maintenance/archive-transactions/step', [SettingsController::class, 'archiveTransactionsStep'])->name('settings.maintenance.archive-transactions-step');
        Route::post('/settings/maintenance/cache-database/prune', [SettingsController::class, 'pruneDatabaseCache'])->name('settings.maintenance.cache-database.prune');
        Route::post('/settings/maintenance/cache-database/retention', [SettingsController::class, 'updateDatabaseCacheRetention'])->name('settings.maintenance.cache-database.retention');
    });

    Route::middleware(['web.permission.any:scripts,settings'])->group(function () {
        // URL เก่า — รายการสคริปต์ย้ายไปเป็นแท็บในหน้า "บำรุงรักษาและสคริปต์" แล้ว
        Route::get('/settings/scripts', fn () => redirect()->route('settings.maintenance', ['tab' => 'scripts']))->name('settings.scripts.index');
        Route::get('/settings/scripts/{slug}', [SettingsScriptController::class, 'show'])->name('settings.scripts.show');
        Route::post('/settings/scripts/{slug}/run', [SettingsScriptController::class, 'run'])->name('settings.scripts.run');
        Route::post('/settings/scripts/fill-hospital-coordinates/init', [SettingsScriptController::class, 'fillHospitalCoordinatesInit'])->name('settings.scripts.fill-hospital-coordinates.init');
        Route::post('/settings/scripts/fill-hospital-coordinates/step', [SettingsScriptController::class, 'fillHospitalCoordinatesStep'])->name('settings.scripts.fill-hospital-coordinates.step');
        Route::get('/settings/scripts/fill-hospital-coordinates/stats', [SettingsScriptController::class, 'fillHospitalCoordinatesStats'])->name('settings.scripts.fill-hospital-coordinates.stats');
        Route::post('/settings/scripts/fill-hospital-coordinates/schedule', [SettingsScriptController::class, 'fillHospitalCoordinatesSchedule'])->name('settings.scripts.fill-hospital-coordinates.schedule');
        Route::post('/settings/scripts/assign-regions/{entity}/init', [SettingsScriptController::class, 'assignRegionsInit'])->where('entity', 'hospital|factory')->name('settings.scripts.assign-regions.init');
        Route::post('/settings/scripts/assign-regions/{entity}/step', [SettingsScriptController::class, 'assignRegionsStep'])->where('entity', 'hospital|factory')->name('settings.scripts.assign-regions.step');
        Route::get('/settings/scripts/assign-regions/{entity}/stats', [SettingsScriptController::class, 'assignRegionsStats'])->where('entity', 'hospital|factory')->name('settings.scripts.assign-regions.stats');
    });

    Route::middleware(['system.health.access'])->group(function () {
        Route::get('/system-health', [SystemHealthController::class, 'index'])->name('system-health.index');
        Route::get('/api/system-health/data', [SystemHealthController::class, 'getHealthData'])->name('system-health.data');
        Route::get('/api/system-health/slow-queries', [SystemHealthController::class, 'getSlowQueries'])->name('system-health.slow-queries');
        Route::get('/api/system-health/performance-chart', [SystemHealthController::class, 'getPerformanceChart'])->name('system-health.performance-chart');
        Route::get('/api/system-health/database-performance', [SystemHealthController::class, 'getDatabasePerformance'])->name('system-health.database-performance');
    });

    Route::get('/notifications', [NotificationController::class, 'showIndex'])->name('notifications.index');
    Route::get('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open')->whereNumber('id');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::post('/notifications/clear-all', [NotificationController::class, 'destroyAll'])->name('notifications.clear-all');

    Route::get('/my/notification-preferences', [MyNotificationPreferencesController::class, 'edit'])->name('my.notification-preferences');
    Route::post('/my/notification-preferences', [MyNotificationPreferencesController::class, 'update'])->name('my.notification-preferences.update');

    Route::get('/api/notifications', [NotificationController::class, 'index'])->name('api.notifications.index');
    Route::get('/api/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('api.notifications.unread-count');
    Route::post('/api/notifications/{id}/mark-read', [NotificationController::class, 'markAsRead'])->name('api.notifications.mark-read');
    Route::post('/api/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('api.notifications.mark-all-read');
    Route::delete('/api/notifications/{id}', [NotificationController::class, 'destroy'])->name('api.notifications.destroy');

    Route::get('/test-notification', function () {
        if (! Auth::check()) {
            return response()->json(['error' => 'Not authenticated'], 401);
        }

        $user = Auth::user();

        $notifications = Notification::forUser($user->id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $unreadCount = Notification::forUser($user->id)->unread()->count();

        return response()->json([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
            'total_notifications' => $notifications->count(),
        ]);
    });
});
