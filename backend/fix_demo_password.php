<?php
// Force error display
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set environment
putenv('APP_ENV=development');

// Define constants
define('API_ACCESS', true);

// Load autoloader
require_once __DIR__ . '/vendor/autoload.php';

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
    }
});

// Load config
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

try {
    // Get instances
    $db = BeyondTrailTales\Core\Database::getInstance();
    $auth = BeyondTrailTales\Core\Auth::getInstance();
    
    echo "Fixing demo user password...\n\n";
    
    // Generate new password hash
    $newPassword = 'demo123';
    $newHash = $auth->hashPassword($newPassword);
    
    echo "New password hash: " . $newHash . "\n";
    
    // Update user
    $affected = $db->update('users', 
        ['password' => $newHash], 
        'email = :email', 
        ['email' => 'demo@beyondtrailtales.com']
    );
    
    echo "Updated rows: " . $affected . "\n";
    
    // Verify
    $user = $db->select('users', 'email = :email', ['email' => 'demo@beyondtrailtales.com'], ['single' => true]);
    $verified = $auth->verifyPassword($newPassword, $user['password']);
    
    echo "Verification: " . ($verified ? "SUCCESS" : "FAILED") . "\n";
    
} catch (Exception $e) {
    echo "\nError: " . $e->getMessage() . "\n";
}