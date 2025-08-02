<?php
/**
 * Database Migration Runner
 * 
 * Run this script to execute all database migrations
 */

// Define API_ACCESS to allow config files
define('API_ACCESS', true);

// Load configuration
require_once __DIR__ . '/../config/database.php';

// Migration table
$migrationTable = 'migrations';

try {
    // Connect to database
    $pdo = new PDO(getDatabaseDSN(), DB_USER, DB_PASS, PDO_OPTIONS);
    
    echo "Connected to database successfully.\n";
    
    // Create migrations table if not exists
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS {$migrationTable} (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(255) NOT NULL,
            executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_migration (migration)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    echo "Migrations table ready.\n\n";
    
    // Get executed migrations
    $stmt = $pdo->query("SELECT migration FROM {$migrationTable}");
    $executedMigrations = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Get migration files
    $migrationFiles = glob(__DIR__ . '/migrations/*.sql');
    sort($migrationFiles);
    
    $migrationsRun = 0;
    
    foreach ($migrationFiles as $file) {
        $migrationName = basename($file);
        
        if (in_array($migrationName, $executedMigrations)) {
            echo "Skipping: {$migrationName} (already executed)\n";
            continue;
        }
        
        echo "Running: {$migrationName}...";
        
        try {
            // Read migration content
            $sql = file_get_contents($file);
            
            // Execute the entire SQL file at once (MySQL can handle multiple statements)
            $pdo->exec($sql);
            
            // Record migration
            $stmt = $pdo->prepare("INSERT INTO {$migrationTable} (migration) VALUES (:migration)");
            $stmt->execute(['migration' => $migrationName]);
            
            echo " ✓\n";
            $migrationsRun++;
            
        } catch (Exception $e) {
            echo " ✗\n";
            echo "Error: " . $e->getMessage() . "\n";
            exit(1);
        }
    }
    
    if ($migrationsRun === 0) {
        echo "\nNo new migrations to run.\n";
    } else {
        echo "\nSuccessfully ran {$migrationsRun} migration(s).\n";
    }
    
    // Show database status
    echo "\nDatabase tables:\n";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        echo "  - {$table}\n";
    }
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\nMigration complete!\n";