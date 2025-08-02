<?php
// Error diagnostic script
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: text/plain');

echo "=== BeyondTrailTales Backend Diagnostics ===\n\n";

// 1. Check PHP version
echo "1. PHP Version: " . PHP_VERSION . "\n";
echo "   Required: 7.4 or higher\n\n";

// 2. Check required extensions
echo "2. Required PHP Extensions:\n";
$required_extensions = ['pdo', 'pdo_mysql', 'json', 'mbstring', 'openssl'];
foreach ($required_extensions as $ext) {
    echo "   - $ext: " . (extension_loaded($ext) ? "✓ Loaded" : "✗ Missing") . "\n";
}
echo "\n";

// 3. Check if Composer autoload exists
echo "3. Composer Autoload:\n";
$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    echo "   ✓ Found at: $autoload\n";
} else {
    echo "   ✗ Missing! Run: composer install\n";
}
echo "\n";

// 4. Check database connection
echo "4. Database Connection:\n";
try {
    $pdo = new PDO('mysql:host=localhost;dbname=beyondtrailtales;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "   ✓ Connected successfully\n";
    
    // Check tables
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "   Tables found: " . count($tables) . "\n";
    if (count($tables) > 0) {
        foreach ($tables as $table) {
            echo "     - $table\n";
        }
    }
} catch (PDOException $e) {
    echo "   ✗ Connection failed: " . $e->getMessage() . "\n";
    echo "   Make sure:\n";
    echo "   - MySQL is running in XAMPP\n";
    echo "   - Database 'beyondtrailtales' exists\n";
}
echo "\n";

// 5. Check file permissions
echo "5. Directory Permissions:\n";
$dirs = [
    __DIR__,
    __DIR__ . '/api',
    __DIR__ . '/core',
    __DIR__ . '/config'
];
foreach ($dirs as $dir) {
    echo "   - " . basename($dir) . "/: " . (is_readable($dir) ? "✓ Readable" : "✗ Not readable") . "\n";
}
echo "\n";

// 6. Check core files
echo "6. Core Files:\n";
$core_files = [
    'core/Database.php',
    'core/Auth.php',
    'core/Request.php',
    'core/Response.php',
    'config/database.php',
    'config/auth.php',
    'api/index.php',
    'api/v1/router.php',
    'api/v1/auth.php'
];
foreach ($core_files as $file) {
    $path = __DIR__ . '/' . $file;
    echo "   - $file: " . (file_exists($path) ? "✓ Exists" : "✗ Missing") . "\n";
}
echo "\n";

// 7. Test a simple API call
echo "7. API Test:\n";
$test_url = 'http://localhost/beyondtrailtales/backend/api/';
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'timeout' => 5,
        'ignore_errors' => true
    ]
]);
$response = @file_get_contents($test_url, false, $context);
if ($response !== false) {
    echo "   ✓ API root accessible\n";
    $headers = $http_response_header ?? [];
    foreach ($headers as $header) {
        if (strpos($header, 'HTTP/') === 0) {
            echo "   Status: $header\n";
            break;
        }
    }
} else {
    echo "   ✗ API not accessible\n";
    $error = error_get_last();
    if ($error) {
        echo "   Error: " . $error['message'] . "\n";
    }
}
echo "\n";

// 8. Check error log location
echo "8. Error Log Location:\n";
echo "   PHP Error Log: " . ini_get('error_log') . "\n";
echo "   Apache Error Log: C:\\xampp2\\apache\\logs\\error.log\n";
echo "\n";

echo "=== End of Diagnostics ===\n";