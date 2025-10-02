<?php
// Simple browser test
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');

try {
    require 'vendor/autoload.php';
    $app = require_once 'bootstrap/app.php';
    $app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
    
    // Test connection
    $test = DB::select("SELECT 1 as test");
    
    // Count all transactions
    $countAll = DB::select("SELECT COUNT(*) as count FROM tb_transaction WHERE inactive = 0");
    
    // Count without signature
    $countNoSig = DB::select("
        SELECT COUNT(*) as count 
        FROM tb_transaction a
        LEFT JOIN tb_transaction_sign ts ON a.id = ts.transaction_id AND ts.inactive = 0
        WHERE a.inactive = 0 AND ts.id IS NULL
    ");
    
    // Get sample data
    $sampleData = DB::select("
        SELECT id, doc_date, ref_no, hospital_id 
        FROM tb_transaction 
        WHERE inactive = 0 
        LIMIT 3
    ");
    
    echo json_encode([
        'status' => 'success',
        'connection_test' => $test,
        'total_transactions' => $countAll[0]->count,
        'transactions_without_signature' => $countNoSig[0]->count,
        'sample_data' => $sampleData
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
