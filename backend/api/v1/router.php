<?php
/**
 * API v1 Router
 * 
 * Routes requests to appropriate controllers
 */

// Prevent direct access
if (!defined('API_ACCESS')) {
    http_response_code(403);
    die('Direct access not permitted');
}

use BeyondTrailTales\Core\Response;

// Parse the URI to get endpoint and resource ID
$parts = explode('/', trim($uri, '/'));
$endpoint = $parts[0] ?? '';
$resourceId = $parts[1] ?? null;
$subResource = $parts[2] ?? null;

// Map endpoints to files
$endpoints = [
    'auth' => 'auth.php',
    'users' => 'users.php',
    'trips' => 'trips.php',
    'gear' => 'gear.php',
    'backpacks' => 'backpacks.php',
    'packing-lists' => 'packing-lists.php',
    'photos' => 'photos.php',
    'weather' => 'weather.php'
];

// Route to appropriate endpoint
if (isset($endpoints[$endpoint])) {
    // Set resource ID and sub-resources in request if present
    $params = [];
    if ($resourceId !== null) {
        $params['id'] = $resourceId;
    }
    if ($subResource !== null) {
        $params['sub_action'] = $subResource;
    }
    
    // Handle special routing for backpacks
    if ($endpoint === 'backpacks') {
        // Handle template creation: POST /backpacks/from-template/{templateId}
        if ($resourceId === 'from-template' && $subResource !== null) {
            $params['id'] = 'from-template';
            $params['template_id'] = $subResource;
        }
        // Handle other sub-actions: GET /backpacks/templates, POST /backpacks/{id}/duplicate
        elseif ($resourceId === 'templates') {
            $params['id'] = 'templates';
        }
        elseif ($subResource === 'duplicate' || $subResource === 'suggestions') {
            // Keep existing params structure
        }
    }
    
    if (!empty($params)) {
        $request->setParams($params);
    }
    
    // Include the endpoint file
    require_once __DIR__ . '/' . $endpoints[$endpoint];
} else {
    // List available endpoints
    if (empty($endpoint)) {
        Response::success([
            'version' => 'v1',
            'endpoints' => array_map(function($endpoint) {
                return "/v1/{$endpoint}";
            }, array_keys($endpoints))
        ], 'API v1 endpoints');
    } else {
        Response::notFound('Endpoint not found');
    }
}