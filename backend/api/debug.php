<?php
/**
 * Debug endpoint to test API routing
 */

header('Content-Type: application/json');

// Allow CORS for debugging
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

$debug = [
    'request_uri' => $_SERVER['REQUEST_URI'],
    'parsed_url' => parse_url($_SERVER['REQUEST_URI']),
    'path_info' => $_SERVER['PATH_INFO'] ?? 'not set',
    'script_name' => $_SERVER['SCRIPT_NAME'],
    'method' => $_SERVER['REQUEST_METHOD'],
    'headers' => getallheaders(),
    'body' => json_decode(file_get_contents('php://input'), true),
    'server' => [
        'SERVER_SOFTWARE' => $_SERVER['SERVER_SOFTWARE'] ?? 'unknown',
        'SERVER_NAME' => $_SERVER['SERVER_NAME'] ?? 'unknown',
        'HTTP_HOST' => $_SERVER['HTTP_HOST'] ?? 'unknown',
    ]
];

echo json_encode($debug, JSON_PRETTY_PRINT);