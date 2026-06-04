<?php

/**
 * One-off (P3.2): split monolith into domain controllers. Facade removed in cleanup Phase B.
 * Do not re-run unless restoring a full source file. See docs/MOBILE_API_CLEANUP_AND_PERF_PLAN.md
 */

function extractMethod(string $src, string $method): string
{
    $needle = 'public function '.$method.'(';
    $start = strpos($src, $needle);
    if ($start === false) {
        return '';
    }

    $doc = strrpos(substr($src, 0, $start), '/**');
    if ($doc !== false && $start - $doc < 800) {
        $start = $doc;
    }

    $brace = strpos($src, '{', $start);
    if ($brace === false) {
        return '';
    }

    $depth = 0;
    $len = strlen($src);
    for ($i = $brace; $i < $len; $i++) {
        $ch = $src[$i];
        if ($ch === '{') {
            $depth++;
        } elseif ($ch === '}') {
            $depth--;
            if ($depth === 0) {
                return substr($src, $start, $i - $start + 1);
            }
        }
    }

    return '';
}

$srcPath = dirname(__DIR__).'/app/Http/Controllers/Api/MobileCollectionListController.php';
$src = file_get_contents($srcPath);

$map = [
    'MobileCollectionListController' => [
        'getTransactionsHOS', 'getTransactionsFAC', 'getFactoryAndCheckIN', 'getDateTimeServer', 'getHomeCollectionStats',
    ],
    'MobileTransactionSignatureController' => ['saveSignature', 'getSignature', 'checkIn'],
    'MobileTransactionDetailController' => [
        'getTankScanForChange', 'saveTanknoScanQrcode', 'saveEmployeeToTransaction', 'getTransactionEMP',
        'delTransactionEMP', 'searchTankQrCode', 'saveTransactionDtl', 'getTransactionDTL', 'delTransactionDtl',
        'saveTanknoScanQrcodeTankChange',
    ],
    'MobileFirstWeightController' => [
        'getHospitalFirstWeight', 'getFirstWeightByHospital', 'saveFirstWeightByHospital',
        'saveFirstWeightPositionHosFac', 'deleteFirstWeightByHospital',
    ],
    'MobileDamageController' => [
        'getBinDamageWaitApprove', 'deleteBinDamageWaitApprove', 'saveBinDamageWaitApprove',
        'saveImageBinDamageWaitApprove', 'getImageBinDamageWaitApprove',
    ],
    'MobileAuxiliaryDataController' => [
        'getRequestChangeAllName', 'getDataRequestChangeByUser', 'saveDataRequestChangeByUser',
        'getDataToLocalStorage', 'saveDataLocalStorage', 'getPrepareData', 'getParentZone',
    ],
];

$imports = [
    'MobileCollectionListController' => <<<'IMP'
use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\Mobile\MobileHomeCollectionStatsCache;
use App\Services\Mobile\MobileHospitalBuiltListCache;
use App\Services\Mobile\MobileHospitalCollectionListBuilder;
use App\Services\Mobile\MobileListIncludeFlags;
use App\Services\Mobile\MobileListPagination;
use App\Services\Mobile\MobileOpenTransactionListQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
IMP,
    'MobileTransactionSignatureController' => <<<'IMP'
use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Mobile\MobileHomeCollectionStatsCache;
use App\Services\Mobile\MobileHospitalBuiltListCache;
use App\Services\Mobile\MobileMutationGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
IMP,
    'MobileTransactionDetailController' => <<<'IMP'
use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
IMP,
    'MobileFirstWeightController' => <<<'IMP'
use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
IMP,
    'MobileDamageController' => <<<'IMP'
use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
IMP,
    'MobileAuxiliaryDataController' => <<<'IMP'
use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
IMP,
];

foreach ($map as $class => $methods) {
    $body = '';
    foreach ($methods as $method) {
        $code = extractMethod($src, $method);
        if ($code === '') {
            fwrite(STDERR, "MISSING {$class}::{$method}\n");
            exit(1);
        }
        $code = str_replace('$this->getAppVersion()', '$this->mobileApiAppVersion()', $code);
        $body .= $code."\n\n";
    }

    $out = "<?php\n\nnamespace App\\Http\\Controllers\\Api;\n\n{$imports[$class]}\n\nclass {$class} extends Controller\n{\n    use RespondsWithMobileJson;\n\n{$body}}\n";
    $path = dirname(__DIR__)."/app/Http/Controllers/Api/{$class}.php";
    file_put_contents($path, $out);
    echo "Wrote {$class}.php\n";
}

echo "Done.\n";
