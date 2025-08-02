<?php
// Standalone test login endpoint
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Get input
$input = json_decode(file_get_contents('php://input'), true);

// Check credentials
if ($input['email'] === 'demo@beyondtrailtales.com' && $input['password'] === 'demo123') {
    // Return mock success response
    echo json_encode([
        'success' => true,
        'data' => [
            'user' => [
                'id' => 1,
                'email' => 'demo@beyondtrailtales.com',
                'name' => 'Demo User',
                'is_active' => true
            ],
            'tokens' => [
                'access_token' => 'mock_token_' . time(),
                'refresh_token' => 'mock_refresh_' . time()
            ]
        ]
    ]);
} else {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => [
            'message' => 'Invalid credentials',
            'code' => 'INVALID_CREDENTIALS'
        ]
    ]);
}