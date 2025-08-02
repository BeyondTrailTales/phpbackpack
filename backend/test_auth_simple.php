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
    
    echo "Testing authentication system...\n\n";
    
    // Test data
    $email = 'demo@beyondtrailtales.com';
    $password = 'demo123';
    
    // Find user
    $user = $db->select('users', 'email = :email', ['email' => $email], ['single' => true]);
    
    if ($user) {
        echo "✓ User found: " . $user['username'] . "\n";
        echo "  Email: " . $user['email'] . "\n";
        echo "  Active: " . ($user['is_active'] ? 'Yes' : 'No') . "\n";
        
        // Test password
        $passwordMatch = $auth->verifyPassword($password, $user['password']);
        echo "\n✓ Password verification: " . ($passwordMatch ? "SUCCESS" : "FAILED") . "\n";
        
        if ($passwordMatch) {
            // Generate tokens
            try {
                $tokens = $auth->generateTokens($user['id'], $user['email']);
                echo "\n✓ Token generation: SUCCESS\n";
                echo "  Access token (first 50 chars): " . substr($tokens['access_token'], 0, 50) . "...\n";
                echo "  Refresh token (first 50 chars): " . substr($tokens['refresh_token'], 0, 50) . "...\n";
                
                // Try to insert refresh token
                $tokenHash = hash('sha256', $tokens['refresh_token']);
                $refreshTokenId = $db->insert('refresh_tokens', [
                    'user_id' => $user['id'],
                    'token_hash' => $tokenHash,
                    'expires_at' => date('Y-m-d H:i:s', time() + JWT_REFRESH_TOKEN_EXPIRY)
                ]);
                
                echo "\n✓ Refresh token stored: ID " . $refreshTokenId . "\n";
                
            } catch (Exception $e) {
                echo "\n✗ Token generation error: " . $e->getMessage() . "\n";
            }
        }
    } else {
        echo "✗ User not found\n";
    }
    
} catch (Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    echo "  File: " . $e->getFile() . "\n";
    echo "  Line: " . $e->getLine() . "\n";
    echo "\nTrace:\n" . $e->getTraceAsString() . "\n";
}