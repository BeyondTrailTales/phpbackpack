<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Define API_ACCESS to allow includes
define('API_ACCESS', true);

// Include database config
require_once __DIR__ . '/config/database.php';

echo "<h3>Testing Database Connection</h3>\n";

// Test connection
$result = testDatabaseConnection();

echo "<pre>";
print_r($result);
echo "</pre>\n";

// If successful, check tables
if ($result['success']) {
    try {
        $pdo = new PDO(getDatabaseDSN(), DB_USER, DB_PASS, PDO_OPTIONS);
        
        echo "<h3>Checking Database Tables</h3>\n";
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        
        echo "<pre>";
        print_r($tables);
        echo "</pre>\n";
        
        // Check users table
        if (in_array('users', $tables)) {
            echo "<h3>Users Table Structure</h3>\n";
            $columns = $pdo->query("DESCRIBE users")->fetchAll();
            echo "<pre>";
            print_r($columns);
            echo "</pre>\n";
            
            // Check for demo user
            echo "<h3>Checking for Demo User</h3>\n";
            $stmt = $pdo->prepare("SELECT id, email, name, is_active FROM users WHERE email = ?");
            $stmt->execute(['demo@beyondtrailtales.com']);
            $demoUser = $stmt->fetch();
            
            if ($demoUser) {
                echo "<pre>";
                print_r($demoUser);
                echo "</pre>\n";
            } else {
                echo "<p>Demo user not found!</p>\n";
            }
        } else {
            echo "<p>Users table not found!</p>\n";
        }
        
    } catch (PDOException $e) {
        echo "<p>Error: " . $e->getMessage() . "</p>\n";
    }
}