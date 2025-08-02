<?php
/**
 * Direct login test
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Test login endpoint directly
$loginUrl = 'http://localhost/beyondtrailtales/backend/api/v1/auth/login';

$data = [
    'email' => 'demo@beyondtrailtales.com',
    'password' => 'demo123'
];

$options = [
    'http' => [
        'method' => 'POST',
        'header' => [
            'Content-Type: application/json',
            'Accept: application/json'
        ],
        'content' => json_encode($data)
    ]
];

$context = stream_context_create($options);
$response = @file_get_contents($loginUrl, false, $context);

$result = [
    'request_url' => $loginUrl,
    'request_data' => $data,
    'response_headers' => $http_response_header ?? [],
    'response_body' => $response ? json_decode($response, true) : null,
    'error' => $response === false ? error_get_last() : null
];

// Also test what the API sees
echo json_encode($result, JSON_PRETTY_PRINT);