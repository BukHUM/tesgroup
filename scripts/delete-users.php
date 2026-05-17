#!/usr/bin/env php
<?php

/**
 * สคริปต์ลบพนักงานแบบ bulk — เรียก Artisan users:delete-bulk
 *
 * ตัวอย่าง:
 *   php scripts/delete-users.php
 *   php scripts/delete-users.php --status=inactive --department=01
 *   php scripts/delete-users.php --status=inactive --department=01,02 --execute
 */

$root = dirname(__DIR__);

if (! is_file($root.'/artisan')) {
    $err = \defined('STDERR') ? STDERR : fopen('php://stderr', 'w');
    fwrite($err, "ไม่พบ Laravel artisan ที่ {$root}\n");
    exit(1);
}

$args = array_slice($argv, 1);
$escaped = array_map(static fn (string $a): string => escapeshellarg($a), $args);
$cmd = 'php '.escapeshellarg($root.'/artisan').' users:delete-bulk';
if ($escaped !== []) {
    $cmd .= ' '.implode(' ', $escaped);
}

passthru($cmd, $exitCode);
exit($exitCode);
