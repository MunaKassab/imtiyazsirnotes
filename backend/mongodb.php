<?php

header('Content-Type: application/json; charset=utf-8');

$apiUrl = 'http://127.0.0.1:3000/api/mongodb/test-data';

$ch = curl_init($apiUrl);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 10
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

if ($response === false) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'MongoDB API connection failed',
        'error' => $error
    ]);

    exit;
}

http_response_code($httpCode);
echo $response;

?>


