<?php
define('API_ACCESS', true);
require_once __DIR__ . '/config/database.php';

try {
    $pdo = new PDO(getDatabaseDSN(), DB_USER, DB_PASS, PDO_OPTIONS);
    
    echo "All tables in database:\n";
    $result = $pdo->query('SHOW TABLES');
    while ($row = $result->fetch(PDO::FETCH_NUM)) {
        echo "- " . $row[0] . "\n";
    }
    
    echo "\nChecking gear table structure:\n";
    $result = $pdo->query('DESCRIBE gear');
    while ($row = $result->fetch()) {
        echo $row['Field'] . ' - ' . $row['Type'] . "\n";
    }
    
    echo "\nChecking packing_lists table structure:\n";
    $result = $pdo->query('DESCRIBE packing_lists');
    while ($row = $result->fetch()) {
        echo $row['Field'] . ' - ' . $row['Type'] . "\n";
    }
    
    echo "\nChecking packing_list_items table structure:\n";
    $result = $pdo->query('DESCRIBE packing_list_items');
    while ($row = $result->fetch()) {
        echo $row['Field'] . ' - ' . $row['Type'] . "\n";
    }
    
    echo "\nChecking gear_categories table:\n";
    $result = $pdo->query('SELECT * FROM gear_categories');
    while ($row = $result->fetch()) {
        echo $row['id'] . ' - ' . $row['name'] . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}