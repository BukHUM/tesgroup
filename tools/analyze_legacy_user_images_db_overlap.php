<?php

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;

$csv = __DIR__.'/../data-log/tb_user_202606141600.csv';
$csvIds = [];
if (($f = fopen($csv, 'r')) !== false) {
    $h = fgetcsv($f);
    while (($r = fgetcsv($f)) !== false) {
        $row = array_combine($h, $r);
        $csvIds[(int) $row['id']] = trim($row['user_img'] ?? '');
    }
    fclose($f);
}

$dbIds = User::pluck('id')->map(fn ($id) => (int) $id)->all();
$dbIdSet = array_flip($dbIds);

$inBoth = 0;
$inDbWithImg = 0;
$canImport = 0;
$iconOnly = 0;
$missingFile = 0;

$usersDir = __DIR__.'/../data-log/users';
$flatFiles = [];
foreach (glob($usersDir.'/*.*') as $f) {
    $flatFiles[basename($f)] = true;
}
$subdirFiles = [];
foreach (glob($usersDir.'/img*', GLOB_ONLYDIR) as $d) {
    foreach (glob($d.'/*') as $f) {
        $subdirFiles[basename($d).'/'.basename($f)] = true;
    }
}

function legacyFileExists(int $id, string $img, array $flat, array $sub): bool
{
    if ($img === '' || $img === 'icon_user_page.png') {
        return false;
    }
    if (preg_match('/^img\d+_/', $img)) {
        return isset($sub['img'.$id.'/'.$img]);
    }
    if (isset($flat[$img])) {
        return true;
    }

    return isset($sub['img'.$id.'/'.$img]);
}

foreach ($dbIds as $id) {
    if (! isset($csvIds[$id])) {
        continue;
    }
    $inBoth++;
    $img = $csvIds[$id];
    if ($img === '') {
        continue;
    }
    $inDbWithImg++;
    if ($img === 'icon_user_page.png') {
        $iconOnly++;
    } elseif (legacyFileExists($id, $img, $flatFiles, $subdirFiles)) {
        $canImport++;
    } else {
        $missingFile++;
    }
}

echo 'CSV ids: '.count($csvIds)."\n";
echo 'DB ids: '.count($dbIds)."\n";
echo 'In both: '.$inBoth."\n";
echo 'DB users with CSV user_img: '.$inDbWithImg."\n";
echo 'Can import (real photo file exists): '.$canImport."\n";
echo 'Icon placeholder only: '.$iconOnly."\n";
echo 'Missing source file: '.$missingFile."\n";
echo 'CSV ids not in DB: '.count(array_diff_key($csvIds, $dbIdSet))."\n";
