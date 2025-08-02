<?php
/**
 * API Entry Point
 * 
 * All API requests are routed through this file
 */

// Define API access constant
define('API_ACCESS', true);
define('REQUEST_ID', uniqid('req_', true));

// Error reporting for development
if (getenv('APP_ENV') === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Load Composer autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Custom autoloader for our classes
spl_autoload_register(function ($class) {
    $prefix = 'BeyondTrailTales\\';
    $base_dir = __DIR__ . '/../';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

// Load core classes
use BeyondTrailTales\Core\Request;
use BeyondTrailTales\Core\Response;
use BeyondTrailTales\Core\Auth;
use BeyondTrailTales\Core\Database;

// Load configuration
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/auth.php';

// Initialize request
$request = new Request();

// API version routing
$uri = $request->getUri();
$baseUrl = '/beyondtrailtales/backend/api';

// Remove base URL from URI
if (strpos($uri, $baseUrl) === 0) {
    $uri = substr($uri, strlen($baseUrl));
}

// Ensure URI starts with /
if (empty($uri) || $uri[0] !== '/') {
    $uri = '/' . $uri;
}

// Route to appropriate version
if (strpos($uri, '/v1') === 0) {
    // Remove /v1 prefix
    $uri = substr($uri, 3);
    if (empty($uri)) {
        $uri = '/';
    }
    
    // Route to v1 endpoints
    require_once __DIR__ . '/v1/router.php';
} else {
    // Default response for root
    if ($uri === '/' || $uri === '') {
        Response::success([
            'name' => 'BeyondTrailTales API',
            'version' => '1.0.0',
            'endpoints' => [
                'v1' => '/v1'
            ],
            'documentation' => '/docs',
            'health' => '/health'
        ], 'Welcome to BeyondTrailTales API');
    } elseif ($uri === '/health') {
        // Health check endpoint
        try {
            $db = Database::getInstance();
            $dbStatus = testDatabaseConnection();
            
            Response::success([
                'status' => 'healthy',
                'database' => $dbStatus['success'] ? 'connected' : 'disconnected',
                'timestamp' => date('c')
            ]);
        } catch (Exception $e) {
            Response::serverError('Health check failed');
        }
    } else {
        Response::notFound('API endpoint not found');
    }
}