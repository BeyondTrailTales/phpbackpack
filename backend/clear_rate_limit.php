<?php
/**
 * Clear rate limit for demo user
 */

define('API_ACCESS', true);
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/core/Database.php';

use BeyondTrailTales\Core\Database;

header('Content-Type: text/plain');

try {
    $db = Database::getInstance();
    
    echo "Clearing rate limits...\n\n";
    
    // Check if login_attempts table exists
    $tables = $db->getConnection()->query("SHOW TABLES LIKE 'login_attempts'")->fetchAll();
    
    if (empty($tables)) {
        echo "❌ login_attempts table does not exist!\n";
        echo "Please run migrations first.\n";
        exit;
    }
    
    // Show current attempts
    $attempts = $db->select('login_attempts', '1=1');
    echo "Current login attempts: " . count($attempts) . "\n";
    
    if (count($attempts) > 0) {
        echo "\nAttempts by identifier:\n";
        foreach ($attempts as $attempt) {
            echo "  - " . $attempt['identifier'] . " at " . $attempt['created_at'] . " from IP " . $attempt['ip_address'] . "\n";
        }
    }
    
    // Clear all attempts
    $deleted = $db->delete('login_attempts', '1=1');
    echo "\n✅ Cleared all login attempts!\n";
    
    // For development, let's also disable rate limiting
    echo "\nFor development, you can disable rate limiting by:\n";
    echo "1. Setting LOGIN_ATTEMPTS_LIMIT to a very high number (e.g., 999) in config/auth.php\n";
    echo "2. Or modifying the auth.php endpoint to skip rate limit check in development\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}