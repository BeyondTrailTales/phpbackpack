<?php
// Force error display
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Set environment
putenv('APP_ENV=development');

// Define constants
define('API_ACCESS', true);
define('REQUEST_ID', uniqid('req_', true));

echo "<h3>API Debug Test</h3>\n";

// Load autoloader
$autoloadFile = __DIR__ . '/vendor/autoload.php';
if (!file_exists($autoloadFile)) {
    die("Autoloader not found. Run 'composer install' first.\n");
}
require_once $autoloadFile;

echo "<p>✓ Autoloader loaded</p>\n";

// Register custom autoloader
spl_autoload_register(function ($class) {
    $prefix = 'BeyondTrailTales\\';
    $base_dir = __DIR__ . '/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    if (file_exists($file)) {
        require $file;
        echo "<p>✓ Loaded: $file</p>\n";
    } else {
        echo "<p>✗ Not found: $file</p>\n";
    }
});

// Test class loading
try {
    // Load configuration
    require_once __DIR__ . '/config/cors.php';
    echo "<p>✓ CORS config loaded</p>\n";
    
    require_once __DIR__ . '/config/auth.php';
    echo "<p>✓ Auth config loaded</p>\n";
    
    require_once __DIR__ . '/config/database.php';
    echo "<p>✓ Database config loaded</p>\n";
    
    // Test instantiation
    $db = BeyondTrailTales\Core\Database::getInstance();
    echo "<p>✓ Database instance created</p>\n";
    
    $auth = BeyondTrailTales\Core\Auth::getInstance();
    echo "<p>✓ Auth instance created</p>\n";
    
    // Test database connection
    $testResult = testDatabaseConnection();
    if ($testResult['success']) {
        echo "<p>✓ Database connected: " . $testResult['version'] . "</p>\n";
    } else {
        echo "<p>✗ Database connection failed: " . $testResult['error'] . "</p>\n";
    }
    
    echo "<h4>All systems operational!</h4>\n";
    
} catch (Exception $e) {
    echo "<h4>Error:</h4>\n";
    echo "<pre>" . $e->getMessage() . "\n\n";
    echo $e->getTraceAsString() . "</pre>\n";
}