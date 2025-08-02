<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Define API_ACCESS to allow includes
define('API_ACCESS', true);

// Include required files
require_once __DIR__ . '/config/database.php';

echo "<h3>Testing Auth System Debug</h3>\n";

try {
    $pdo = new PDO(getDatabaseDSN(), DB_USER, DB_PASS, PDO_OPTIONS);
    
    // Check for demo user with correct column names
    echo "<h3>Checking for Demo User</h3>\n";
    $stmt = $pdo->prepare("SELECT id, email, username, first_name, last_name, is_active, password FROM users WHERE email = ?");
    $stmt->execute(['demo@beyondtrailtales.com']);
    $demoUser = $stmt->fetch();
    
    if ($demoUser) {
        echo "<pre>";
        print_r($demoUser);
        echo "</pre>\n";
        
        // Test password verification
        $testPassword = 'demo123456';
        $passwordMatch = password_verify($testPassword, $demoUser['password']);
        echo "<p>Password verification for 'demo123456': " . ($passwordMatch ? "SUCCESS" : "FAILED") . "</p>\n";
        
        // Check the actual password hash format
        echo "<p>Password hash format: " . (substr($demoUser['password'], 0, 7) === '$2y$10$' ? "Correct bcrypt format" : "Incorrect format") . "</p>\n";
    } else {
        echo "<p>Demo user not found! Let's check all users:</p>\n";
        $allUsers = $pdo->query("SELECT id, email, username FROM users")->fetchAll();
        echo "<pre>";
        print_r($allUsers);
        echo "</pre>\n";
    }
    
    // Check API endpoint configuration
    echo "<h3>Checking API Endpoint</h3>\n";
    $apiUrl = "http://localhost/beyondtrailtales/backend/api/v1/auth/login";
    echo "<p>Expected API URL: $apiUrl</p>\n";
    
} catch (PDOException $e) {
    echo "<p>Error: " . $e->getMessage() . "</p>\n";
}