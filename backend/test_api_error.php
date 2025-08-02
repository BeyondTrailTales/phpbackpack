<?php
// Enable all error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

// Test API endpoint with error logging
$apiUrl = 'http://localhost/beyondtrailtales/backend/api/v1/auth/login';

// Demo credentials
$loginData = [
    'email' => 'demo@beyondtrailtales.com',
    'password' => 'demo123'
];

$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($loginData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Accept: application/json'
]);

echo "Testing Login API\n";
echo "URL: $apiUrl\n";
echo "Data: " . json_encode($loginData) . "\n\n";

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    echo "CURL Error: $error\n";
} else {
    echo "HTTP Code: $httpCode\n";
    echo "Response: " . $response . "\n";
}

// Check error log
if (file_exists(__DIR__ . '/php_errors.log')) {
    echo "\nPHP Error Log:\n";
    echo file_get_contents(__DIR__ . '/php_errors.log');
}