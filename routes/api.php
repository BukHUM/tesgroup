<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HospitalController;
use App\Http\Controllers\Api\FactoryController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\CarController;
use App\Http\Controllers\Api\WasteTypeController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\TankQrcodeController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\BuyItemController;
use App\Http\Controllers\Api\MobileAuxiliaryDataController;
use App\Http\Controllers\Api\MobileFactoryVisitController;
use App\Http\Controllers\Api\MobileDamageController;
use App\Http\Controllers\Api\MobileFirstWeightController;
use App\Http\Controllers\Api\MobileTransactionDetailController;
use App\Http\Controllers\Api\MobileTransactionSignatureController;
use App\Http\Controllers\Api\MobileDocumentController;
use App\Http\Controllers\Api\MobileAppLogController;
use App\Http\Controllers\Api\MobileLineController;
use App\Http\Controllers\Api\MobileCollectionListController;
use App\Http\Controllers\LineWebhookController;
use App\Http\Controllers\PublicSurveyController;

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

// LINE Messaging API webhook (no auth — signature verified in controller)
Route::post('/line/webhook', [LineWebhookController::class, 'handle']);

// Public API routes (no authentication required)
// รูปโปรไฟล์ mobile: อยู่ routes/web.php (signed URL) — ไม่ผ่าน HandleApiAuthentication
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/login-imei', [AuthController::class, 'loginImei']);
Route::get('/mobile/config/public', [\App\Http\Controllers\Api\MobileConfigController::class, 'publicConfig']);
Route::get('/getdatetime', [MobileCollectionListController::class, 'getDateTimeServer']);

// Legacy path spelling — must match authenticated mobiletransection/hos (no public list).
Route::post('/mobiletransaction/hos', [MobileCollectionListController::class, 'getTransactionsHOS'])
    ->middleware('auth:sanctum');

// Transactions routes (no auth required for now)
Route::get('/transactions', [TransactionController::class, 'getTransactions']);
Route::post('/transactions', [TransactionController::class, 'getTransactions']);

// Simple test endpoint for mobile app
Route::post('/transactions/test', function(\Illuminate\Http\Request $request) {
    try {
        $data = [
            [
                'id' => 1,
                'ord_id' => 'TN-000001',
                'hospital_name' => 'โรงพยาบาลทดสอบ',
                'fac_name' => 'โรงงานทดสอบ',
                'ord_date' => '2024-01-01',
                'status' => 'pending',
                'hospital_id' => '1',
                'fac_id' => '1',
                'created_by' => '1',
                'created_at' => '2024-01-01 10:00:00',
                'updated_at' => '2024-01-01 10:00:00'
            ],
            [
                'id' => 2,
                'ord_id' => 'TN-000002', 
                'hospital_name' => 'โรงพยาบาลตัวอย่าง',
                'fac_name' => 'โรงงานตัวอย่าง',
                'ord_date' => '2024-01-02',
                'status' => 'completed',
                'hospital_id' => '2',
                'fac_id' => '2',
                'created_by' => '1',
                'created_at' => '2024-01-02 10:00:00',
                'updated_at' => '2024-01-02 10:00:00'
            ]
        ];
        
        return response()->json([
            'fnsuccess' => true,
            'data' => $data,
            'message' => 'Test data loaded successfully'
        ])
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin')
        ->header('Access-Control-Allow-Credentials', 'true');
        
    } catch (\Throwable $e) {
        return response()->json([
            'fnsuccess' => false,
            'data' => [],
            'message' => $e->getMessage(),
            'error' => $e->getMessage()
        ], 500)
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin')
        ->header('Access-Control-Allow-Credentials', 'true');
    }
});

// Test endpoint to check user data (no auth required)
Route::get('/test-user/{uname}', function($uname) {
    try {
        $user = \App\Models\MyUser::where('uname', $uname)->first();
        
        if (!$user) {
            return response()->json([
                'found' => false,
                'message' => 'User not found',
                'uname' => $uname
            ])->header('Access-Control-Allow-Origin', '*');
        }
        
        return response()->json([
            'found' => true,
            'user' => [
                'id' => $user->id,
                'uname' => $user->uname,
                'full_name' => $user->full_name,
                'inactive' => $user->inactive,
                'password_hash' => substr($user->password, 0, 20) . '...',
                'created_at' => $user->created_at,
            ]
        ])->header('Access-Control-Allow-Origin', '*');
        
    } catch (\Throwable $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ])->header('Access-Control-Allow-Origin', '*');
    }
});

// Test endpoint to check password (no auth required)
Route::post('/test-password', function(\Illuminate\Http\Request $request) {
    try {
        $uname = $request->input('uname');
        $password = $request->input('password');
        
        $user = \App\Models\MyUser::where('uname', $uname)->first();
        
        if (!$user) {
            return response()->json([
                'found' => false,
                'message' => 'User not found',
                'uname' => $uname
            ])->header('Access-Control-Allow-Origin', '*');
        }
        
        $passwordCheck = \Illuminate\Support\Facades\Hash::check($password, $user->password);
        
        return response()->json([
            'found' => true,
            'password_match' => $passwordCheck,
            'user' => [
                'id' => $user->id,
                'uname' => $user->uname,
                'full_name' => $user->full_name,
                'inactive' => $user->inactive,
            ],
            'test_password' => $password,
            'password_hash' => substr($user->password, 0, 20) . '...',
        ])->header('Access-Control-Allow-Origin', '*');
        
    } catch (\Throwable $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ])->header('Access-Control-Allow-Origin', '*');
    }
});

// Protected API routes (require authentication)
Route::middleware(['auth:sanctum', 'mobile.menu'])->group(function () {
    // Authentication routes
    Route::post('/auth/saveNewPassword', [AuthController::class, 'saveNewPassword']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/getUserLogin', [AuthController::class, 'tokenAuthentication']);
    Route::get('/auth/avatar-image', [AuthController::class, 'avatarImage']);
    Route::get('/mobile/config', [\App\Http\Controllers\Api\MobileConfigController::class, 'show']);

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
    foreach (['/mobile/start-work/factory-options', '/mobiletransection/start-work/factory-options'] as $startWorkPath) {
        Route::match(['get', 'post'], $startWorkPath, [\App\Http\Controllers\Api\MobileStartWorkController::class, 'factoryOptions']);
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
    Route::post('/requestchange/data/get', [MobileAuxiliaryDataController::class, 'getDataRequestChangeByUser']);
    Route::post('/requestchange/data/save', [MobileAuxiliaryDataController::class, 'saveDataRequestChangeByUser']);

    // Local Storage routes
    Route::post('/localstorage/data/save', [MobileAuxiliaryDataController::class, 'saveDataLocalStorage']);

    // Mobile documents — DocA5 contract for Flutter; rendering on Laravel only (no eqmPDF), see docs/MOBILE_API_CONTRACT.md §3
    Route::get('/mobile/documents/a5', [MobileDocumentController::class, 'docA5']);
    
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
    Route::get('/mobile/transactions/backlog-reasons', [\App\Http\Controllers\Api\MobileBacklogResolutionController::class, 'reasonOptions']);
    Route::post('/mobile/transactions/resolve-backlog', [\App\Http\Controllers\Api\MobileBacklogResolutionController::class, 'resolve']);
    Route::post('/mobiletransaction/start-departure', [MobileLineController::class, 'startDeparture']);
    Route::post('/mobiletransaction/report-location', [MobileLineController::class, 'reportLocation'])
        ->middleware('throttle:120,1');
    Route::post('/mobiletransaction/check-in', [MobileLineController::class, 'checkIn']);
    Route::post('/mobiletransaction/check-out', [MobileLineController::class, 'checkOut']);

    Route::get('/gethomecollectionstats', [MobileCollectionListController::class, 'getHomeCollectionStats']);
    Route::get('/mobile/dashboard/executive', [\App\Http\Controllers\Api\MobileExecutiveDashboardController::class, 'overview']);
    Route::get('/mobile/sync/master-data', [\App\Http\Controllers\Api\MobileMasterDataController::class, 'sync']);
    Route::post('/mobile/sync/qr', [\App\Http\Controllers\Api\MobileMasterDataController::class, 'syncQr']);

    Route::get('/mobile/factory-visit/list', [MobileFactoryVisitController::class, 'list']);
    Route::post('/mobile/factory-visit/eligible', [MobileFactoryVisitController::class, 'eligible']);
    Route::post('/mobile/factory-visit/open', [MobileFactoryVisitController::class, 'open']);
    Route::get('/mobile/factory-visit/{id}', [MobileFactoryVisitController::class, 'show'])->whereNumber('id');
    Route::post('/mobile/factory-visit/{id}/weigh-gross', [MobileFactoryVisitController::class, 'weighGross'])->whereNumber('id');
    Route::post('/mobile/factory-visit/{id}/mark-unloaded', [MobileFactoryVisitController::class, 'markUnloaded'])->whereNumber('id');
    Route::post('/mobile/factory-visit/{id}/weigh-tare', [MobileFactoryVisitController::class, 'weighTare'])->whereNumber('id');
    Route::post('/mobile/factory-visit/{id}/approve', [MobileFactoryVisitController::class, 'approve'])->whereNumber('id');
});

// Routes without authentication (for file uploads)
Route::post('/myuser/uploadimage', [UserController::class, 'uploadIMG']);
Route::post('/buyitem/uploadimage', [BuyItemController::class, 'uploadIMG']);

