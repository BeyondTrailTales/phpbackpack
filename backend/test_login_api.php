<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Test login endpoint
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

echo "<h3>Testing Login API</h3>\n";
echo "<p>URL: $apiUrl</p>\n";
echo "<p>Data: " . json_encode($loginData) . "</p>\n";

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    echo "<p>CURL Error: $error</p>\n";
} else {
    echo "<p>HTTP Code: $httpCode</p>\n";
    echo "<h4>Response:</h4>\n";
    echo "<pre>" . htmlspecialchars($response) . "</pre>\n";
    
    // Pretty print JSON if valid
    $json = json_decode($response, true);
    if ($json) {
        echo "<h4>Parsed Response:</h4>\n";
        echo "<pre>";
        print_r($json);
        echo "</pre>\n";
    }
}