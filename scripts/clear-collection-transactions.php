#!/usr/bin/env php
<?php

/**
 * ล้างบันทึกรายการเก็บขนทั้งหมด — เรียก Artisan transactions:clear-all
 *
 * ตัวอย่าง:
 *   php scripts/clear-collection-transactions.php
 *   php scripts/clear-collection-transactions.php --execute
 *   php scripts/clear-collection-transactions.php --include-inactive --execute
 */

$root = dirname(__DIR__);

if (! is_file($root.'/artisan')) {
    $err = \defined('STDERR') ? STDERR : fopen('php://stderr', 'w');
    fwrite($err, "ไม่พบ Laravel artisan ที่ {$root}\n");
    exit(1);
}

$args = array_slice($argv, 1);
$escaped = array_map(static fn (string $a): string => escapeshellarg($a), $args);
$cmd = 'php '.escapeshellarg($root.'/artisan').' transactions:clear-all';
if ($escaped !== []) {
    $cmd .= ' '.implode(' ', $escaped);
}

passthru($cmd, $exitCode);
exit($exitCode);
