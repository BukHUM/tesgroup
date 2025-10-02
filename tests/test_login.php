<?php
// Test login API
$url = 'http://tesgroup.local/api/auth/login';
$data = [
    'uname' => 'admin',
    'password' => 'password'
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

echo "=== Login API Test ===\n";
echo "URL: $url\n";
echo "Data: " . json_encode($data) . "\n";
echo "Response: $result\n";
echo "=====================\n";

// Check if we got a valid response
$response = json_decode($result, true);
if ($response && isset($response['fnsuccess'])) {
    echo "Login Success: " . ($response['fnsuccess'] ? 'Yes' : 'No') . "\n";
    if (isset($response['user'])) {
        echo "User Data: " . json_encode($response['user']) . "\n";
    }
} else {
    echo "Invalid response format\n";
}
?>
