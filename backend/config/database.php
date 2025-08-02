<?php
/**
 * Database Configuration
 * 
 * This file contains database connection settings for the BeyondTrailTales API
 */

// Prevent direct access
if (!defined('API_ACCESS')) {
    http_response_code(403);
    die('Direct access not permitted');
}

// Database configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'beyondtrailtales');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// PDO options
define('PDO_OPTIONS', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
]);

// Connection pooling settings
define('DB_PERSISTENT', false);
define('DB_TIMEOUT', 30);

// Database table prefix (optional)
define('DB_PREFIX', '');

/**
 * Get database DSN string
 */
function getDatabaseDSN() {
    return sprintf(
        "mysql:host=%s;port=%s;dbname=%s;charset=%s",
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );
}

/**
 * Test database connection
 */
function testDatabaseConnection() {
    try {
        $pdo = new PDO(getDatabaseDSN(), DB_USER, DB_PASS, PDO_OPTIONS);
        return [
            'success' => true,
            'message' => 'Database connection successful',
            'version' => $pdo->query('SELECT VERSION()')->fetchColumn()
        ];
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => 'Database connection failed',
            'error' => $e->getMessage()
        ];
    }
}