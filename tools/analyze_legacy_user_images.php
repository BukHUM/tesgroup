<?php

$csv = __DIR__.'/../data-log/tb_user_202606141600.csv';
$usersDir = __DIR__.'/../data-log/users';

$rows = [];
$h = null;
if (($f = fopen($csv, 'r')) !== false) {
    $h = fgetcsv($f);
    while (($r = fgetcsv($f)) !== false) {
        $rows[] = array_combine($h, $r);
    }
    fclose($f);
}

echo 'Total users: '.count($rows).PHP_EOL;
$withImg = array_filter($rows, fn ($r) => trim($r['user_img'] ?? '') !== '');
echo 'With user_img: '.count($withImg).PHP_EOL;

$patterns = ['flat_png' => 0, 'img_prefix' => 0, 'icon' => 0, 'other' => 0];
foreach ($withImg as $r) {
    $img = trim($r['user_img']);
    if ($img === 'icon_user_page.png') {
        $patterns['icon']++;
    } elseif (preg_match('/^img\d+_/', $img)) {
        $patterns['img_prefix']++;
    } elseif (preg_match('/^\d{4}_/', $img)) {
        $patterns['flat_png']++;
    } else {
        $patterns['other']++;
        echo '  other pattern: '.$img.PHP_EOL;
    }
}
foreach ($patterns as $k => $v) {
    echo "$k: $v".PHP_EOL;
}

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

$found = 0;
$missing = 0;
$missingList = [];
foreach ($withImg as $r) {
    $img = trim($r['user_img']);
    $id = $r['id'];
    if ($img === 'icon_user_page.png') {
        $found++;

        continue;
    }
    $ok = false;
    if (preg_match('/^img\d+_/', $img)) {
        $ok = isset($subdirFiles['img'.$id.'/'.$img]);
    } elseif (isset($flatFiles[$img])) {
        $ok = true;
    } elseif (isset($subdirFiles['img'.$id.'/'.$img])) {
        $ok = true;
    }
    if ($ok) {
        $found++;
    } else {
        $missing++;
        if (count($missingList) < 15) {
            $missingList[] = "id=$id img=$img";
        }
    }
}
echo 'File match found: '.$found.PHP_EOL;
echo 'File match missing: '.$missing.PHP_EOL;
foreach ($missingList as $m) {
    echo '  MISSING: '.$m.PHP_EOL;
}
