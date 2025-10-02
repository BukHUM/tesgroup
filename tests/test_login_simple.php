<?php
// Test login with different credentials
$url = 'http://tesgroup.local/api/auth/login';

$testUsers = [
    ['uname' => 'admin', 'password' => 'admin'],
    ['uname' => 'admin', 'password' => 'password'],
    ['uname' => 'test', 'password' => 'test'],
    ['uname' => 'user', 'password' => 'user']
];

foreach ($testUsers as $user) {
    echo "=== Testing: {$user['uname']} / {$user['password']} ===\n";
    
    $data = json_encode($user);
    $options = [
        'http' => [
            'header' => "Content-Type: application/json\r\n",
            'method' => 'POST',
            'content' => $data
        ]
    ];
    
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    
    if ($result === false) {
        echo "Failed to get response\n";
    } else {
        echo "Response: $result\n";
        $response = json_decode($result, true);
        if ($response && isset($response['fnsuccess'])) {
            echo "Success: " . ($response['fnsuccess'] ? 'Yes' : 'No') . "\n";
            if (isset($response['message'])) {
                echo "Message: " . $response['message'] . "\n";
            }
        }
    }
    echo "\n";
}
?>
