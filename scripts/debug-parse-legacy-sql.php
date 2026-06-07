<?php

require __DIR__.'/parse-legacy-hospital-sql.php';

$rows = parseLegacyHospitalSql(__DIR__.'/../data-log/tb_hospital_202606071317.sql');
echo 'count: '.count($rows)."\n";
foreach ([0, 1, 2] as $i) {
    if (! isset($rows[$i])) {
        continue;
    }
    echo "--- row {$i} ---\n";
    print_r($rows[$i]);
}
