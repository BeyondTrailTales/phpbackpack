<?php
// Set environment
putenv('APP_ENV=development');
define('API_ACCESS', true);

// Load database config
require_once __DIR__ . '/config/database.php';

try {
    $pdo = new PDO(getDatabaseDSN(), DB_USER, DB_PASS, PDO_OPTIONS);
    
    echo "Creating login_attempts table...\n";
    
    $sql = "CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        identifier VARCHAR(255) NOT NULL,
        attempts INT DEFAULT 1,
        last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_identifier (identifier),
        INDEX idx_last_attempt (last_attempt)
    )";
    
    $pdo->exec($sql);
    
    echo "✓ Table created successfully!\n";
    
    // Verify table was created
    $tables = $pdo->query("SHOW TABLES LIKE 'login_attempts'")->fetchAll();
    if (count($tables) > 0) {
        echo "✓ Table verified in database\n";
        
        // Show table structure
        $columns = $pdo->query("DESCRIBE login_attempts")->fetchAll();
        echo "\nTable structure:\n";
        foreach ($columns as $col) {
            echo "  - " . $col['Field'] . " (" . $col['Type'] . ")\n";
        }
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}