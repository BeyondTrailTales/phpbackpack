<?php
/**
 * Fix rate limiting issue
 */

// Direct database connection without framework
$host = 'localhost';
$dbname = 'beyondtrailtales';
$username = 'root';
$password = '';

header('Content-Type: text/plain');

try {
    // Connect to database
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to database successfully.\n\n";
    
    // Check if login_attempts table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'login_attempts'");
    $tableExists = $stmt->fetch();
    
    if (!$tableExists) {
        echo "Creating login_attempts table...\n";
        
        // Create the table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS login_attempts (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                identifier VARCHAR(255) NOT NULL,
                ip_address VARCHAR(45),
                user_agent TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_identifier (identifier),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        echo "✅ Table created!\n\n";
    }
    
    // Show current attempts
    $stmt = $pdo->query("SELECT * FROM login_attempts ORDER BY created_at DESC");
    $attempts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Current login attempts: " . count($attempts) . "\n";
    
    if (count($attempts) > 0) {
        echo "\nRecent attempts:\n";
        foreach ($attempts as $attempt) {
            echo sprintf(
                "  - %s at %s from IP %s\n",
                $attempt['identifier'],
                $attempt['created_at'],
                $attempt['ip_address']
            );
        }
    }
    
    // Clear all attempts
    $pdo->exec("DELETE FROM login_attempts");
    echo "\n✅ Cleared all login attempts!\n";
    
    // Also truncate to reset any auto-increment
    $pdo->exec("TRUNCATE TABLE login_attempts");
    echo "✅ Table truncated!\n";
    
    // Test if we can insert and delete (to ensure table is working)
    $pdo->exec("INSERT INTO login_attempts (identifier, ip_address) VALUES ('test@test.com', '127.0.0.1')");
    $pdo->exec("DELETE FROM login_attempts WHERE identifier = 'test@test.com'");
    echo "✅ Table is working properly!\n";
    
    echo "\n✨ Rate limiting has been cleared. You can now try logging in again.\n";
    
    // Show all tables
    echo "\n\nAll database tables:\n";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        echo "  - $table\n";
    }
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
    
    if (strpos($e->getMessage(), 'Unknown database') !== false) {
        echo "\n❌ Database 'beyondtrailtales' does not exist!\n";
        echo "Please create it in phpMyAdmin first:\n";
        echo "1. Go to http://localhost/phpmyadmin\n";
        echo "2. Click 'New' to create a database\n";
        echo "3. Name it: beyondtrailtales\n";
        echo "4. Set collation to: utf8mb4_unicode_ci\n";
    }
}