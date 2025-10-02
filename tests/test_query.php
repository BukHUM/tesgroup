<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "Testing query without signature filter:\n";
$result1 = DB::select("
    SELECT a.id, a.doc_date, a.ref_no 
    FROM tb_transaction a 
    WHERE a.inactive = 0 
    ORDER BY a.doc_date DESC 
    LIMIT 5
");
echo "Found: " . count($result1) . " records\n";
print_r($result1);

echo "\nTesting query with signature filter:\n";
$result2 = DB::select("
    SELECT a.id, a.doc_date, a.ref_no 
    FROM tb_transaction a 
    LEFT JOIN tb_transaction_sign ts ON a.id = ts.transaction_id AND ts.inactive = 0 
    WHERE a.inactive = 0 AND ts.id IS NULL 
    ORDER BY a.doc_date DESC 
    LIMIT 5
");
echo "Found: " . count($result2) . " records\n";
print_r($result2);

echo "\nTesting full API query:\n";
$result3 = DB::select("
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
    LIMIT 5
");
echo "Found: " . count($result3) . " records\n";
print_r($result3);

?>
