<?php
// Debug request to see what mobile app is calling
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$debug = [
    'method' => $_SERVER['REQUEST_METHOD'],
    'uri' => $_SERVER['REQUEST_URI'],
    'path' => $_SERVER['PATH_INFO'] ?? '',
    'query' => $_SERVER['QUERY_STRING'] ?? '',
    'headers' => getallheaders(),
    'body' => file_get_contents('php://input'),
    'post' => $_POST,
    'get' => $_GET
];

header('Content-Type: application/json');
echo json_encode($debug, JSON_PRETTY_PRINT);
?>
