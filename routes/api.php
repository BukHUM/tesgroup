<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BuyItemController;
use App\Http\Controllers\Api\CarController;
use App\Http\Controllers\Api\FactoryController;
use App\Http\Controllers\Api\HospitalController;
use App\Http\Controllers\Api\MobileAppLogController;
use App\Http\Controllers\Api\MobileAuxiliaryDataController;
use App\Http\Controllers\Api\MobileBacklogResolutionController;
use App\Http\Controllers\Api\MobileCollectionCancelRequestController;
use App\Http\Controllers\Api\MobileCollectionListController;
use App\Http\Controllers\Api\MobileConfigController;
use App\Http\Controllers\Api\MobileDamageController;
use App\Http\Controllers\Api\MobileDocumentController;
use App\Http\Controllers\Api\MobileEquipmentStatusController;
use App\Http\Controllers\Api\MobileExecutiveDashboardController;
use App\Http\Controllers\Api\MobileFactoryVisitController;
use App\Http\Controllers\Api\MobileFirstWeightController;
use App\Http\Controllers\Api\MobileLineController;
use App\Http\Controllers\Api\MobileMasterDataController;
use App\Http\Controllers\Api\MobileOfflineTransactionController;
use App\Http\Controllers\Api\MobileStartWorkController;
use App\Http\Controllers\Api\MobileTransactionCollectionController;
use App\Http\Controllers\Api\MobileTransactionDetailController;
use App\Http\Controllers\Api\MobileTransactionSignatureController;
use App\Http\Controllers\Api\MobileTransferHubController;
use App\Http\Controllers\Api\Public\CorporateStatsController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\TankQrcodeController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WasteTypeController;
use App\Http\Controllers\LineWebhookController;
use App\Http\Controllers\PublicSurveyController;
use App\Http\Middleware\EnsurePublicStatsToken;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Handle preflight OPTIONS requests
Route::options('/{any}', function () {
    return response('', 200)
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin')
        ->header('Access-Control-Allow-Credentials', 'true');
})->where('any', '.*');

// แบบประเมินหลังเช็คเอาท์ (ลูกค้า — ไม่ต้อง login)
Route::post('/public/survey/{token}', [PublicSurveyController::class, 'store'])
    ->where('token', '[A-Za-z0-9]+')
    ->name('survey.store');

// Corporate website public stats (standalone corporate app — aggregates only)
Route::middleware([EnsurePublicStatsToken::class, 'throttle:60,1'])->group(function () {
    Route::get('/public/corporate-stats/summary', [CorporateStatsController::class, 'summary'])
        ->name('api.public.corporate-stats.summary');
    Route::get('/public/corporate-stats/operations', [CorporateStatsController::class, 'operations'])
        ->name('api.public.corporate-stats.operations');
});

// LINE Messaging API webhook (no auth — signature verified in controller)
Route::post('/line/webhook', [LineWebhookController::class, 'handle']);

// Public API routes (no authentication required)
// รูปโปรไฟล์ mobile: อยู่ routes/web.php (signed URL) — ไม่ผ่าน HandleApiAuthentication
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:api-login');
Route::post('/auth/login-imei', [AuthController::class, 'loginImei'])->middleware('throttle:api-login');
Route::post('/auth/device-registration-request', [AuthController::class, 'submitDeviceRegistrationRequest'])->middleware('throttle:api-login');
Route::post('/auth/device-registration-status', [AuthController::class, 'deviceRegistrationStatus'])->middleware('throttle:api-login');
Route::get('/mobile/config/public', [MobileConfigController::class, 'publicConfig']);
Route::get('/getdatetime', [MobileCollectionListController::class, 'getDateTimeServer']);

// Legacy path spelling — must match authenticated mobiletransection/hos (no public list).
Route::post('/mobiletransaction/hos', [MobileCollectionListController::class, 'getTransactionsHOS'])
    ->middleware(['auth:sanctum', 'mobile.maintenance']);

// Transactions routes (no auth required for now)
Route::get('/transactions', [TransactionController::class, 'getTransactions']);
Route::post('/transactions', [TransactionController::class, 'getTransactions']);

// Protected API routes (require authentication)
Route::middleware(['auth:sanctum', 'mobile.maintenance', 'mobile.menu'])->group(function () {
    // Authentication routes
    Route::post('/auth/saveNewPassword', [AuthController::class, 'saveNewPassword']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::match(['get', 'post'], '/auth/getUserLogin', [AuthController::class, 'tokenAuthentication']);
    Route::get('/auth/avatar-image', [AuthController::class, 'avatarImage']);
    Route::get('/mobile/config', [MobileConfigController::class, 'show']);

    // Mobile client logs → storage/logs/mobile-app-*.log (see config/logging.php channel `mobile_app`)
    Route::post('/mobile/logs', [MobileAppLogController::class, 'store'])
        ->middleware('throttle:90,1');

    // Hospital routes
    Route::get('/hospitals', [HospitalController::class, 'index']);
    Route::get('/hospital/type', [HospitalController::class, 'getHospitalType']);
    Route::get('/hospital/payment', [HospitalController::class, 'getPaymentType']);
    Route::post('/hospital/contract/get', [HospitalController::class, 'getHospitalContract']);
    Route::post('/hospital/contract/save', [HospitalController::class, 'saveDataContract']);
    Route::post('/hospital/contract/transaction/get', [HospitalController::class, 'getTransactionContract']);
    Route::post('/hospital/save', [HospitalController::class, 'saveDataHospital']);
    Route::post('/hospital/allzone/get', [HospitalController::class, 'getAllZoneId']);

    // Factory routes
    Route::get('/factorys', [FactoryController::class, 'index']);
    Route::post('/factory/save', [FactoryController::class, 'saveDataFactory']);

    // User routes
    Route::get('/myuser', [UserController::class, 'index']);
    Route::get('/department', [UserController::class, 'getDepartment']);
    Route::post('/myuser/save', [UserController::class, 'saveDataUser']);
    Route::post('/checkin', [UserController::class, 'checkInQrCode']);
    Route::post('/checkin/today-list', [UserController::class, 'listTodayCheckins']);
    Route::post('/checkin/pending-shift', [UserController::class, 'listPendingShiftCheckins']);
    Route::post('/checkin/checkout', [UserController::class, 'checkOutQrCode']);
    Route::post('/checkin/remove-prepare-scan', [UserController::class, 'removePrepareScan']);
    Route::post('/checkin/end-day-status', [UserController::class, 'endDayStatus']);
    Route::post('/checkin/end-day', [UserController::class, 'endDayCheckout']);
    foreach (['/mobile/start-work/factory-options', '/mobiletransection/start-work/factory-options'] as $startWorkPath) {
        Route::match(['get', 'post'], $startWorkPath, [MobileStartWorkController::class, 'factoryOptions']);
    }

    // Car routes
    Route::get('/cars', [CarController::class, 'index']);
    Route::post('/cars', [CarController::class, 'cars']);

    // Waste Type routes
    Route::get('/wastetype', [WasteTypeController::class, 'index']);
    Route::post('/wastetype/save', [WasteTypeController::class, 'saveDataWasteType']);

    // Supplier routes
    Route::get('/suppliers', [SupplierController::class, 'index']);
    Route::post('/suppliers/save-data-supplier', [SupplierController::class, 'saveDataSupplier']);

    // Tank QR Code routes
    Route::get('/tankqrcode/genlot/get', [TankQrcodeController::class, 'getTankQrcodeGenLot']);
    Route::post('/tankqrcode/genlot/where', [TankQrcodeController::class, 'getTankQrcodeGenLotWhere']);
    Route::post('/tankqrcode/genlot/delete', [TankQrcodeController::class, 'deleteTankQrcodeGenLot']);
    Route::post('/tankqrcode/genlot/save', [TankQrcodeController::class, 'saveTankQrcodeGenLot']);

    // Transaction routes (moved to public routes above)
    Route::post('/transactionsByDAY', [TransactionController::class, 'getTransactionsByDAY']);
    Route::post('/transaction/save', [TransactionController::class, 'saveDataTransaction']);
    Route::post('/transaction/saveAction', [TransactionController::class, 'saveDataTransactionAction']);
    Route::post('/transactionDTL', [TransactionController::class, 'getTransactionsDetail']);
    Route::post('/data/prepare', [TransactionController::class, 'prepareData']);

    // Mobile Transaction routes (canonical + legacy spellings — same handler)
    foreach (['/mobiletransaction/hos', '/mobiletransection/hos'] as $mobileHosPath) {
        Route::post($mobileHosPath, [MobileCollectionListController::class, 'getTransactionsHOS']);
    }
    foreach (['/mobiletransaction/fac', '/mobiletransection/fac'] as $mobileFacPath) {
        Route::post($mobileFacPath, [MobileCollectionListController::class, 'getTransactionsFAC']);
    }
    foreach (['/mobiletransaction/allfacAndCheckin', '/mobiletransection/allfacAndCheckin'] as $mobileFacCheckinPath) {
        Route::post($mobileFacCheckinPath, [MobileCollectionListController::class, 'getFactoryAndCheckIN']);
    }
    Route::post('/mobiletankforchange', [MobileTransactionDetailController::class, 'getTankScanForChange']);
    Route::post('/savetanknoscanqrcode', [MobileTransactionDetailController::class, 'saveTanknoScanQrcode']);
    Route::post('/deltanknoscanqrcode', [MobileTransactionDetailController::class, 'deleteTanknoScanQrcode']);
    foreach (['/transactiondtl/save', '/transectiondtl/save'] as $mobileDtlSavePath) {
        Route::post($mobileDtlSavePath, [MobileTransactionDetailController::class, 'saveTransactionDtl']);
    }
    foreach (['/transactiondtl/get', '/transectiondtl/get'] as $mobileDtlGetPath) {
        Route::post($mobileDtlGetPath, [MobileTransactionDetailController::class, 'getTransactionDTL']);
    }
    foreach (['/transactiondtl/del', '/transectiondtl/del'] as $mobileDtlDelPath) {
        Route::post($mobileDtlDelPath, [MobileTransactionDetailController::class, 'delTransactionDtl']);
    }
    foreach (['/transactiondtl/signature/save', '/transectiondtl/signature/save'] as $mobileSignSavePath) {
        Route::post($mobileSignSavePath, [MobileTransactionSignatureController::class, 'saveSignature']);
    }
    foreach (['/transactiondtl/signature/get', '/transectiondtl/signature/get'] as $mobileSignGetPath) {
        Route::post($mobileSignGetPath, [MobileTransactionSignatureController::class, 'getSignature']);
    }
    Route::post('/mobile/transaction/{transactionId}/signatures/auto-confirm', [MobileTransactionSignatureController::class, 'autoConfirmSignature'])->whereNumber('transactionId');
    Route::post('/tanknoscan/changeto', [MobileTransactionDetailController::class, 'saveTanknoScanQrcodeTankChange']);
    foreach (['/transactionemp/get', '/transectionemp/get'] as $mobileEmpGetPath) {
        Route::post($mobileEmpGetPath, [MobileTransactionDetailController::class, 'getTransactionEMP']);
    }
    foreach (['/transactionemp/del', '/transectionemp/del'] as $mobileEmpDelPath) {
        Route::post($mobileEmpDelPath, [MobileTransactionDetailController::class, 'delTransactionEMP']);
    }
    foreach (['/addEmployeeToTransaction', '/addEmployeeToTransection'] as $mobileAddEmpPath) {
        Route::post($mobileAddEmpPath, [MobileTransactionDetailController::class, 'saveEmployeeToTransaction']);
    }

    // First Weight routes
    Route::post('/firstweight/tank/lookup', [MobileFirstWeightController::class, 'lookupTankFirstWeight']);
    Route::post('/firstweight/hostpitals/get', [MobileFirstWeightController::class, 'getHospitalFirstWeight']);
    Route::post('/firstweight/binsbyhospital/get', [MobileFirstWeightController::class, 'getFirstWeightByHospital']);
    Route::post('/firstweight/binsbyhospital/save', [MobileFirstWeightController::class, 'saveFirstWeightByHospital']);
    Route::post('/firstweight/binsbyhospital/position_hos_fac/save', [MobileFirstWeightController::class, 'saveFirstWeightPositionHosFac']);
    Route::post('/firstweight/binsbyhospital/delete', [MobileFirstWeightController::class, 'deleteFirstWeightByHospital']);

    // Damage routes
    Route::post('/damage/binswaitapprove/get', [MobileDamageController::class, 'getBinDamageWaitApprove']);
    Route::post('/damage/binswaitapprove/delete', [MobileDamageController::class, 'deleteBinDamageWaitApprove']);
    Route::post('/damage/binswaitapprove/save', [MobileDamageController::class, 'saveBinDamageWaitApprove']);
    Route::post('/damage/binswaitapprove/image/save', [MobileDamageController::class, 'saveImageBinDamageWaitApprove']);
    Route::post('/damage/binswaitapprove/image/get', [MobileDamageController::class, 'getImageBinDamageWaitApprove']);

    // Request Change routes
    Route::post('/requestchange/allname/get', [MobileAuxiliaryDataController::class, 'getRequestChangeAllName']);
    Route::post('/requestchange/tank/lookup', [MobileAuxiliaryDataController::class, 'lookupRequestChangeTank']);
    Route::post('/requestchange/data/get', [MobileAuxiliaryDataController::class, 'getDataRequestChangeByUser']);
    Route::post('/requestchange/data/save', [MobileAuxiliaryDataController::class, 'saveDataRequestChangeByUser']);

    // Local Storage routes
    Route::post('/localstorage/data/save', [MobileAuxiliaryDataController::class, 'saveDataLocalStorage']);

    // Mobile documents — DocA5 contract for Flutter; rendering on Laravel only (no eqmPDF), see docs/MOBILE_API_CONTRACT.md §3
    Route::get('/mobile/documents/a5', [MobileDocumentController::class, 'docA5']);
    Route::get('/mobile/documents/receipt', [MobileDocumentController::class, 'receipt']);

    // Buy Item routes
    Route::get('/buyitems', [BuyItemController::class, 'index']);
    Route::post('/buyitems/itemgroup/get', [BuyItemController::class, 'getItemGroup']);
    Route::post('/buyitems/prefix/get', [BuyItemController::class, 'getPreFix']);
    Route::post('/buyitem/get', [BuyItemController::class, 'getBuyItem']);
    Route::post('/buyitem/save', [BuyItemController::class, 'saveDataBuyItem']);

    // LINE collection notifications (Flutter จะเรียกทีหลัง — API พร้อมใช้แล้ว)
    Route::post('/mobile/transaction/start-departure', [MobileLineController::class, 'startDeparture']);
    Route::post('/mobile/transaction/report-location', [MobileLineController::class, 'reportLocation'])
        ->middleware('throttle:120,1');
    Route::post('/mobile/transaction/check-in', [MobileLineController::class, 'checkIn']);
    Route::post('/mobile/transaction/check-out', [MobileLineController::class, 'checkOut']);
    Route::get('/mobile/transactions/backlog-reasons', [MobileBacklogResolutionController::class, 'reasonOptions']);
    Route::post('/mobile/transactions/resolve-backlog', [MobileBacklogResolutionController::class, 'resolve']);

    Route::get('/mobile/collection-cancel-requests', [MobileCollectionCancelRequestController::class, 'index']);
    Route::post('/mobile/collection-cancel-requests', [MobileCollectionCancelRequestController::class, 'store']);
    Route::post('/mobile/collection-cancel-requests/{id}/approve', [MobileCollectionCancelRequestController::class, 'approve'])->whereNumber('id');
    Route::post('/mobile/collection-cancel-requests/{id}/reject', [MobileCollectionCancelRequestController::class, 'reject'])->whereNumber('id');
    Route::post('/mobile/collection-cancel-requests/{id}/withdraw', [MobileCollectionCancelRequestController::class, 'withdraw'])->whereNumber('id');
    // Alias ให้ตรงสไตล์ path อื่นของแอป (hos/fac) — บาง proxy ที่ staging
    // จัดการ /api/mobile/transactions/* แปลก ทำให้มือถือได้ 502 + body 405
    foreach (['/mobiletransaction/resolve-backlog', '/mobiletransection/resolve-backlog'] as $resolveBacklogPath) {
        Route::post($resolveBacklogPath, [MobileBacklogResolutionController::class, 'resolve']);
    }
    foreach (['/mobiletransaction/backlog-reasons', '/mobiletransection/backlog-reasons'] as $backlogReasonsPath) {
        Route::get($backlogReasonsPath, [MobileBacklogResolutionController::class, 'reasonOptions']);
    }
    Route::post('/mobiletransaction/start-departure', [MobileLineController::class, 'startDeparture']);
    Route::post('/mobiletransaction/report-location', [MobileLineController::class, 'reportLocation'])
        ->middleware('throttle:120,1');
    Route::post('/mobiletransaction/check-in', [MobileLineController::class, 'checkIn']);
    Route::post('/mobiletransaction/check-out', [MobileLineController::class, 'checkOut']);

    Route::get('/gethomecollectionstats', [MobileCollectionListController::class, 'getHomeCollectionStats']);
    Route::get('/mobile/dashboard/executive', [MobileExecutiveDashboardController::class, 'overview']);
    Route::get('/mobile/equipment-status', [MobileEquipmentStatusController::class, 'show']);
    Route::get('/mobile/sync/master-data', [MobileMasterDataController::class, 'sync']);
    Route::post('/mobile/sync/qr', [MobileMasterDataController::class, 'syncQr']);

    Route::get('/mobile/factory-visit/list', [MobileFactoryVisitController::class, 'list']);
    Route::post('/mobile/factory-visit/eligible', [MobileFactoryVisitController::class, 'eligible']);
    Route::post('/mobile/factory-visit/open', [MobileFactoryVisitController::class, 'open']);
    Route::get('/mobile/factory-visit/{id}', [MobileFactoryVisitController::class, 'show'])->whereNumber('id');
    Route::post('/mobile/factory-visit/{id}/weigh-gross', [MobileFactoryVisitController::class, 'weighGross'])->whereNumber('id');
    Route::post('/mobile/factory-visit/{id}/mark-unloaded', [MobileFactoryVisitController::class, 'markUnloaded'])->whereNumber('id');
    Route::post('/mobile/factory-visit/{id}/weigh-tare', [MobileFactoryVisitController::class, 'weighTare'])->whereNumber('id');
    Route::post('/mobile/factory-visit/{id}/approve', [MobileFactoryVisitController::class, 'approve'])->whereNumber('id');
    Route::post('/mobile/factory-visit/{id}/cargo-weights/{transaction}', [MobileFactoryVisitController::class, 'updateCargoWeights'])
        ->whereNumber('id')->whereNumber('transaction');
    Route::post('/mobile/factory-visit/{id}/request-weight-edit/{transaction}', [MobileFactoryVisitController::class, 'requestWeightEdit'])
        ->whereNumber('id')->whereNumber('transaction');
    Route::post('/mobile/factory-visit/{id}/reopen/{transaction}', [MobileFactoryVisitController::class, 'reopen'])
        ->whereNumber('id')->whereNumber('transaction');

    Route::get('/mobile/transfer-hub/yard-queue', [MobileTransferHubController::class, 'yardQueue']);
    Route::post('/mobile/transfer-hub/receive', [MobileTransferHubController::class, 'receive']);
    Route::post('/mobile/transfer-hub/loads', [MobileTransferHubController::class, 'storeLoad']);
    Route::get('/mobile/transfer-hub/shipments', [MobileTransferHubController::class, 'shipments']);
    Route::post('/mobile/transfer-hub/shipments', [MobileTransferHubController::class, 'storeShipment']);
    Route::get('/mobile/transfer-hub/shipments/{id}', [MobileTransferHubController::class, 'showShipment'])->whereNumber('id');
    Route::post('/mobile/transfer-hub/shipments/{id}/handover', [MobileTransferHubController::class, 'handoverShipment'])->whereNumber('id');
    Route::patch('/mobile/transfer-hub/shipments/{id}', [MobileTransferHubController::class, 'updateShipment'])->whereNumber('id');
    Route::post('/mobile/transfer-hub/shipments/{id}', [MobileTransferHubController::class, 'updateShipment'])->whereNumber('id');

    Route::get('/mobile/transaction/{transactionId}/photos', [MobileTransactionCollectionController::class, 'photoList'])->whereNumber('transactionId');
    Route::post('/mobile/transaction/{transactionId}/photos', [MobileTransactionCollectionController::class, 'photoSave'])->whereNumber('transactionId');
    Route::post('/mobile/transaction/{transactionId}/photos/delete', [MobileTransactionCollectionController::class, 'photoDelete'])->whereNumber('transactionId');
    Route::get('/mobile/transaction/{transactionId}/customer-confirm/status', [MobileTransactionCollectionController::class, 'confirmationStatus'])->whereNumber('transactionId');
    Route::post('/mobile/transaction/{transactionId}/customer-confirm/generate-pin', [MobileTransactionCollectionController::class, 'generatePin'])->whereNumber('transactionId');
    Route::post('/mobile/transaction/{transactionId}/customer-confirm', [MobileTransactionCollectionController::class, 'confirmPin'])->whereNumber('transactionId');
    Route::post('/mobile/transaction/{transactionId}/customer-confirm/verify-pin-for-signature', [MobileTransactionCollectionController::class, 'verifyPinForSignature'])->whereNumber('transactionId');
    Route::post('/mobile/transaction/{transactionId}/customer-confirm/auto', [MobileTransactionCollectionController::class, 'confirmAuto'])->whereNumber('transactionId');
    Route::post('/mobile/transaction/{transactionId}/customer-confirm/defer-portal', [MobileTransactionCollectionController::class, 'deferPortal'])->whereNumber('transactionId');
    Route::post('/mobile/transaction/{transactionId}/bag-weigh', [MobileTransactionCollectionController::class, 'bagWeigh'])->whereNumber('transactionId');
    Route::post('/mobile/transaction/{transactionId}/equipment-on-truck', [MobileTransactionCollectionController::class, 'markEquipmentOnTruck'])->whereNumber('transactionId');

    Route::post('/mobile/offline-transactions', [MobileOfflineTransactionController::class, 'create']);
    Route::post('/mobile/offline-transactions/{clientTxnId}/weights', [MobileOfflineTransactionController::class, 'weights'])
        ->whereUuid('clientTxnId');
    Route::post('/mobile/offline-transactions/{clientTxnId}/photos', [MobileOfflineTransactionController::class, 'photos'])
        ->whereUuid('clientTxnId');
    Route::post('/mobile/offline-transactions/{clientTxnId}/signatures', [MobileOfflineTransactionController::class, 'signatures'])
        ->whereUuid('clientTxnId');
});

// Routes without authentication (for file uploads)
Route::post('/myuser/uploadimage', [UserController::class, 'uploadIMG']);
Route::post('/buyitem/uploadimage', [BuyItemController::class, 'uploadIMG']);
