<?php
// Test login with POST data
$url = 'http://tesgroup.local/login_simple.php';
$data = json_encode(['uname' => 'admin', 'password' => 'admin']);

$options = [
    'http' => [
        'header' => "Content-Type: application/json\r\n",
        'method' => 'POST',
        'content' => $data
    ]
];

$context = stream_context_create($options);
$result = file_get_contents($url, false, $context);

echo "=== Login Test ===\n";
echo "URL: $url\n";
echo "Data: $data\n";
echo "Response: $result\n";
echo "==================\n";

$response = json_decode($result, true);
if ($response && isset($response['fnsuccess'])) {
    echo "Login Success: " . ($response['fnsuccess'] ? 'Yes' : 'No') . "\n";
    echo "Message: " . $response['message'] . "\n";
    if (isset($response['user']) && !empty($response['user'])) {
        echo "User: " . json_encode($response['user']) . "\n";
    }
}
?>
