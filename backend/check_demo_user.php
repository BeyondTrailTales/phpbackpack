<?php
/**
 * Check if demo user exists and test password
 */

define('API_ACCESS', true);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Auth.php';

use BeyondTrailTales\Core\Database;
use BeyondTrailTales\Core\Auth;

header('Content-Type: text/plain');

try {
    $db = Database::getInstance();
    $auth = Auth::getInstance();
    
    echo "Checking demo user...\n\n";
    
    // Check if user exists
    $user = $db->select('users', 'email = :email', ['email' => 'demo@beyondtrailtales.com'], ['single' => true]);
    
    if ($user) {
        echo "✅ Demo user found:\n";
        echo "   ID: " . $user['id'] . "\n";
        echo "   Email: " . $user['email'] . "\n";
        echo "   Name: " . $user['name'] . "\n";
        echo "   Active: " . ($user['is_active'] ? 'Yes' : 'No') . "\n";
        echo "   Email Verified: " . ($user['email_verified'] ? 'Yes' : 'No') . "\n\n";
        
        // Test password
        $testPassword = 'demo123';
        $isValid = $auth->verifyPassword($testPassword, $user['password_hash']);
        
        if ($isValid) {
            echo "✅ Password 'demo123' is valid!\n";
        } else {
            echo "❌ Password 'demo123' is NOT valid!\n";
            echo "   Stored hash: " . substr($user['password_hash'], 0, 20) . "...\n";
            
            // Try to set the correct password
            echo "\nUpdating password...\n";
            $newHash = $auth->hashPassword($testPassword);
            $db->update('users', ['password_hash' => $newHash], 'id = :id', ['id' => $user['id']]);
            echo "✅ Password updated!\n";
        }
    } else {
        echo "❌ Demo user NOT found!\n";
        echo "\nPlease run: php database/seeds/demo_user.php\n";
    }
    
    // Check database tables
    echo "\n\nDatabase tables:\n";
    $stmt = $db->getConnection()->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        echo "  - $table\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}