#!/usr/bin/env php
<?php

/**
 * เพิ่มตำแหน่งพนักงานขับรถ (501) ให้พนักงานรหัส TESD*
 *
 * ตัวอย่าง:
 *   php scripts/add-tesd-driver-department.php
 *   php scripts/add-tesd-driver-department.php --execute
 *   php scripts/add-tesd-driver-department.php --user-code=TESD457 --execute
 */

$root = dirname(__DIR__);

if (! is_file($root.'/artisan')) {
    $err = \defined('STDERR') ? STDERR : fopen('php://stderr', 'w');
    fwrite($err, "ไม่พบ Laravel artisan ที่ {$root}\n");
    exit(1);
}

$args = array_slice($argv, 1);
$escaped = array_map(static fn (string $a): string => escapeshellarg($a), $args);
$cmd = 'php '.escapeshellarg($root.'/artisan').' users:add-department --department=501 --code-prefix=TESD';
if ($escaped !== []) {
    $cmd .= ' '.implode(' ', $escaped);
}

passthru($cmd, $exitCode);
exit($exitCode);
