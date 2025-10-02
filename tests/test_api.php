<?php
// Test API endpoint
$url = 'http://tesgroup.local/api/transactions/test';
$data = [
    'where' => '5',
    'txt' => '2020/05/04',
    'uname' => '123'
];

$options = [
    'http' => [
        'header' => "Content-Type: application/json\r\n",
        'method' => 'POST',
        'content' => json_encode($data)
    ]
];

$context = stream_context_create($options);
$result = file_get_contents($url, false, $context);

echo "=== API Test Result ===\n";
echo "URL: $url\n";
echo "Data: " . json_encode($data) . "\n";
echo "Response: $result\n";
echo "========================\n";

// Test with curl if available
if (function_exists('curl_init')) {
    echo "\n=== CURL Test ===\n";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_VERBOSE, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    
    echo "HTTP Code: $httpCode\n";
    echo "Response: $response\n";
    if ($error) {
        echo "Error: $error\n";
    }
    
    curl_close($ch);
    echo "===================\n";
}
?>
