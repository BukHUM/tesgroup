#!/usr/bin/env php
<?php

/**
 * สคริปต์ล้าง "สายงาน" ที่ผูกอยู่กับโรงพยาบาลทั้งหมด — เรียก Artisan hospitals:clear-routes
 *
 * ตัวอย่าง:
 *   php scripts/clear-hospital-routes.php
 *   php scripts/clear-hospital-routes.php --limit=50
 *   php scripts/clear-hospital-routes.php --include-inactive
 *   php scripts/clear-hospital-routes.php --execute
 */

$root = dirname(__DIR__);

if (! is_file($root.'/artisan')) {
    $err = \defined('STDERR') ? STDERR : fopen('php://stderr', 'w');
    fwrite($err, "ไม่พบ Laravel artisan ที่ {$root}\n");
    exit(1);
}

$args = array_slice($argv, 1);
$escaped = array_map(static fn (string $a): string => escapeshellarg($a), $args);
$cmd = 'php '.escapeshellarg($root.'/artisan').' hospitals:clear-routes';
if ($escaped !== []) {
    $cmd .= ' '.implode(' ', $escaped);
}

passthru($cmd, $exitCode);
exit($exitCode);

