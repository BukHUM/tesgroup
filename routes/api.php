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
use App\Http\Controllers\Api\MobileTransactionController;
use App\Http\Controllers\Api\MobileDocumentController;
use App\Http\Controllers\Api\MobileAppLogController;
use App\Http\Controllers\Api\MobileLineController;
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
Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('/mobile/config/public', [\App\Http\Controllers\Api\MobileConfigController::class, 'publicConfig']);
Route::get('/getdatetime', [MobileTransactionController::class, 'getDateTimeServer']);

// Legacy path spelling — must match authenticated mobiletransection/hos (no public list).
Route::post('/mobiletransaction/hos', [MobileTransactionController::class, 'getTransactionsHOS'])
    ->middleware('auth:sanctum');

// Simple test endpoint for mobiletransaction
Route::get('/mobiletransaction/hos/test', function(\Illuminate\Http\Request $request) {
    try {
        // ใช้ query เดียวกันกับ MobileTransactionController เพื่อกรองเฉพาะรายการที่ยังไม่เสร็จสิ้น
        $data = \Illuminate\Support\Facades\DB::select("
            SELECT 
                a.id,
                a.doc_date,
                a.ref_no,
                a.hospital_id,
                b.hospital_name,
                b.latitude as hospt_lat,
                b.longitude as host_long,
                a.factory_id,
                c.shot_name as factory_name,
                c.latitude as fac_lat,
                c.longitude as fac_long,
                a.waste_type_id,
                d.waste_name,
                a.tank_ids,
                a.note,
                CONCAT('000000000000000', a.id) as orderno,
                'hos' as dt_group,
                (SELECT SUM(td.tank_waste_weight) FROM tb_transaction_dtl td WHERE td.transaction_id = a.id AND td.inactive = 0) as sum_wg,
                c.address as fac_address,
                a.time_in,
                a.time_out,
                a.car_id,
                e.car_no,
                a.tankcar,
                a.qty,
                b.zone_id,
                (SELECT COUNT(DISTINCT td.qr_id) FROM tb_transaction_dtl td WHERE td.transaction_id = a.id AND td.inactive = 0) as tankhos,
                CASE 
                    WHEN ts.id IS NULL THEN 'pending'
                    ELSE 'completed'
                END as status
            FROM tb_transaction a
            LEFT JOIN tb_hospital b ON a.hospital_id = b.id AND b.inactive = 0
            LEFT JOIN tb_factory c ON a.factory_id = c.id AND c.inactive = 0
            LEFT JOIN tb_waste_type d ON a.waste_type_id = d.id AND d.inactive = 0
            LEFT JOIN tb_car e ON a.car_id = e.id AND e.inactive = 0
            LEFT JOIN tb_transaction_sign ts ON a.id = ts.transaction_id AND ts.inactive = 0
            WHERE a.inactive = 0 
            AND ts.id IS NULL
            ORDER BY a.doc_date DESC
            LIMIT 10
        ");
        
        $hoscode = \Illuminate\Support\Facades\DB::select("select id,hospital_code from tb_hospital where inactive = 0 and hospital_code IS NOT NULL and hospital_code <> '' order by hospital_code");
        
        return response()->json([
            'fnsuccess' => 'true',
            'data' => $data,
            'hoscode' => $hoscode,
            'message' => 'Test data loaded successfully'
        ])
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin')
        ->header('Access-Control-Allow-Credentials', 'true');
        
    } catch (\Throwable $e) {
        return response()->json([
            'fnsuccess' => 'false',
            'data' => [],
            'hoscode' => [],
            'message' => $e->getMessage(),
            'error' => $e->getMessage()
        ], 500)
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin')
        ->header('Access-Control-Allow-Credentials', 'true');
    }
});

Route::post('/mobiletransaction/hos/test', function(\Illuminate\Http\Request $request) {
    try {
        // ลอง query ที่ง่ายที่สุดก่อน
        $data = \Illuminate\Support\Facades\DB::select("
            SELECT 
                a.id,
                a.doc_date,
                a.ref_no,
                a.hospital_id,
                'Test Hospital' as hospital_name,
                13.7563 as hospt_lat,
                100.5018 as host_long,
                a.factory_id,
                'Test Factory' as factory_name,
                13.7563 as fac_lat,
                100.5018 as fac_long,
                a.waste_type_id,
                'Test Waste' as waste_name,
                a.tank_ids,
                a.note,
                CONCAT('000000000000000', a.id) as orderno,
                'hos' as dt_group,
                100.50 as sum_wg,
                'Test Address' as fac_address,
                a.time_in,
                a.time_out,
                a.car_id,
                'Test Car' as car_no,
                a.tankcar,
                a.qty,
                1 as zone_id,
                5 as tankhos,
                'pending' as status
            FROM tb_transaction a
            WHERE a.inactive = 0 
            ORDER BY a.doc_date DESC
            LIMIT 5
        ");
        
        $hoscode = \Illuminate\Support\Facades\DB::select("select id,hospital_code from tb_hospital where inactive = 0 and hospital_code IS NOT NULL and hospital_code <> '' order by hospital_code");
        
        return response()->json([
            'fnsuccess' => 'true',
            'data' => $data,
            'hoscode' => $hoscode,
            'message' => 'Test data loaded successfully'
        ])
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin')
        ->header('Access-Control-Allow-Credentials', 'true');
        
    } catch (\Throwable $e) {
        return response()->json([
            'fnsuccess' => 'false',
            'data' => [],
            'hoscode' => [],
            'message' => $e->getMessage(),
            'error' => $e->getMessage()
        ], 500)
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin')
        ->header('Access-Control-Allow-Credentials', 'true');
    }
});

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
Route::middleware('auth:sanctum')->group(function () {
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
    
    // Mobile Transaction routes
    Route::post('/mobiletransaction/hos', [MobileTransactionController::class, 'getTransactionsHOS']);
    Route::post('/mobiletransaction/fac', [MobileTransactionController::class, 'getTransactionsFAC']);
    Route::post('/mobiletransaction/allfacAndCheckin', [MobileTransactionController::class, 'getFactoryAndCheckIN']);
    Route::post('/mobiletankforchange', [MobileTransactionController::class, 'getTankScanForChange']);
    Route::post('/savetanknoscanqrcode', [MobileTransactionController::class, 'saveTanknoScanQrcode']);
    Route::post('/addEmployeeToTransaction', [MobileTransactionController::class, 'saveEmployeeToTransaction']);
    Route::post('/transactionemp/get', [MobileTransactionController::class, 'getTransactionEMP']);
    Route::post('/transactionemp/del', [MobileTransactionController::class, 'delTransactionEMP']);
    Route::post('/searchtankqrcode', [MobileTransactionController::class, 'searchTankQrCode']);
    Route::post('/transactiondtl/save', [MobileTransactionController::class, 'saveTransactionDtl']);
    Route::post('/transactiondtl/get', [MobileTransactionController::class, 'getTransactionDTL']);
    Route::post('/transactiondtl/del', [MobileTransactionController::class, 'delTransactionDtl']);
    Route::post('/transactiondtl/signature/save', [MobileTransactionController::class, 'saveSignature']);
    Route::post('/transactiondtl/signature/get', [MobileTransactionController::class, 'getSignature']);
    Route::post('/tanknoscan/changeto', [MobileTransactionController::class, 'saveTanknoScanQrcodeTankChange']);

    // Legacy Flutter paths (old spellings / wwwAPI-era names) — alias to handlers above
    Route::post('/mobiletransection/hos', [MobileTransactionController::class, 'getTransactionsHOS']);
    Route::post('/mobiletransection/fac', [MobileTransactionController::class, 'getTransactionsFAC']);
    Route::post('/mobiletransection/allfacAndCheckin', [MobileTransactionController::class, 'getFactoryAndCheckIN']);
    Route::post('/transectiondtl/get', [MobileTransactionController::class, 'getTransactionDTL']);
    Route::post('/transectiondtl/del', [MobileTransactionController::class, 'delTransactionDtl']);
    Route::post('/transectiondtl/save', [MobileTransactionController::class, 'saveTransactionDtl']);
    Route::post('/transectiondtl/signature/save', [MobileTransactionController::class, 'saveSignature']);
    Route::post('/transectiondtl/signature/get', [MobileTransactionController::class, 'getSignature']);
    Route::post('/transectionemp/get', [MobileTransactionController::class, 'getTransactionEMP']);
    Route::post('/transectionemp/del', [MobileTransactionController::class, 'delTransactionEMP']);
    Route::post('/addEmployeeToTransection', [MobileTransactionController::class, 'saveEmployeeToTransaction']);
    
    // First Weight routes
    Route::post('/firstweight/hostpitals/get', [MobileTransactionController::class, 'getHospitalFirstWeight']);
    Route::post('/firstweight/binsbyhospital/get', [MobileTransactionController::class, 'getFirstWeightByHospital']);
    Route::post('/firstweight/binsbyhospital/save', [MobileTransactionController::class, 'saveFirstWeightByHospital']);
    Route::post('/firstweight/binsbyhospital/position_hos_fac/save', [MobileTransactionController::class, 'saveFirstWeightPositionHosFac']);
    Route::post('/firstweight/binsbyhospital/delete', [MobileTransactionController::class, 'deleteFirstWeightByHospital']);
    
    // Damage routes
    Route::post('/damage/binswaitapprove/get', [MobileTransactionController::class, 'getBinDamageWaitApprove']);
    Route::post('/damage/binswaitapprove/delete', [MobileTransactionController::class, 'deleteBinDamageWaitApprove']);
    Route::post('/damage/binswaitapprove/save', [MobileTransactionController::class, 'saveBinDamageWaitApprove']);
    Route::post('/damage/binswaitapprove/image/save', [MobileTransactionController::class, 'saveImageBinDamageWaitApprove']);
    Route::post('/damage/binswaitapprove/image/get', [MobileTransactionController::class, 'getImageBinDamageWaitApprove']);
    
    // Request Change routes
    Route::post('/requestchange/allname/get', [MobileTransactionController::class, 'getRequestChangeAllName']);
    Route::post('/requestchange/data/get', [MobileTransactionController::class, 'getDataRequestChangeByUser']);
    Route::post('/requestchange/data/save', [MobileTransactionController::class, 'saveDataRequestChangeByUser']);
    
    // Local Storage routes
    Route::post('/localstorage/data/get', [MobileTransactionController::class, 'getDataToLocalStorage']);
    Route::post('/localstorage/data/save', [MobileTransactionController::class, 'saveDataLocalStorage']);

    // Mobile documents — DocA5 contract for Flutter; rendering on Laravel only (no eqmPDF), see docs/MOBILE_API_CONTRACT.md §3
    Route::get('/mobile/documents/a5', [MobileDocumentController::class, 'docA5']);
    
    // Buy Item routes
    Route::get('/buyitems', [BuyItemController::class, 'index']);
    Route::post('/buyitems/itemgroup/get', [BuyItemController::class, 'getItemGroup']);
    Route::post('/buyitems/prefix/get', [BuyItemController::class, 'getPreFix']);
    Route::post('/buyitem/get', [BuyItemController::class, 'getBuyItem']);
    Route::post('/buyitem/save', [BuyItemController::class, 'saveDataBuyItem']);
    
    // Signature routes
    Route::post('/mobiletransaction/saveSignature', [MobileTransactionController::class, 'saveSignature']);
    Route::post('/mobiletransaction/getSignature', [MobileTransactionController::class, 'getSignature']);
    Route::post('/mobiletransaction/checkIn', [MobileTransactionController::class, 'checkIn']);

    // LINE collection notifications (Flutter จะเรียกทีหลัง — API พร้อมใช้แล้ว)
    Route::post('/mobile/transaction/start-departure', [MobileLineController::class, 'startDeparture']);
    Route::post('/mobile/transaction/report-location', [MobileLineController::class, 'reportLocation'])
        ->middleware('throttle:120,1');
    Route::post('/mobile/transaction/check-in', [MobileLineController::class, 'checkIn']);
    Route::post('/mobile/transaction/check-out', [MobileLineController::class, 'checkOut']);
    Route::post('/mobile/transaction/finish-factory', [MobileLineController::class, 'finishAtFactory']);
    Route::post('/mobiletransaction/start-departure', [MobileLineController::class, 'startDeparture']);
    Route::post('/mobiletransaction/report-location', [MobileLineController::class, 'reportLocation'])
        ->middleware('throttle:120,1');
    Route::post('/mobiletransaction/check-in', [MobileLineController::class, 'checkIn']);
    Route::post('/mobiletransaction/check-out', [MobileLineController::class, 'checkOut']);
    Route::post('/mobiletransaction/finish-factory', [MobileLineController::class, 'finishAtFactory']);

    // Prepare data routes
    Route::get('/prepare', [MobileTransactionController::class, 'getPrepareData']);
    Route::get('/predata/parentzone/get', [MobileTransactionController::class, 'getParentZone']);
    Route::get('/gethomecollectionstats', [MobileTransactionController::class, 'getHomeCollectionStats']);
    Route::get('/mobile/sync/master-data', [\App\Http\Controllers\Api\MobileMasterDataController::class, 'sync']);
    Route::post('/mobile/sync/qr', [\App\Http\Controllers\Api\MobileMasterDataController::class, 'syncQr']);
});

// Routes without authentication (for file uploads)
Route::post('/myuser/uploadimage', [UserController::class, 'uploadIMG']);
Route::post('/buyitem/uploadimage', [BuyItemController::class, 'uploadIMG']);

