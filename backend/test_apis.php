<?php
define('API_ACCESS', true);
require_once __DIR__ . '/config/database.php';

try {
    $pdo = new PDO(getDatabaseDSN(), DB_USER, DB_PASS, PDO_OPTIONS);
    
    echo "Testing Gear API compatibility...\n";
    
    // Test if we can query gear items table
    $result = $pdo->query("SELECT COUNT(*) as count FROM gear_items")->fetch();
    echo "Gear items in database: " . $result['count'] . "\n";
    
    // Test if we can query gear table
    $result = $pdo->query("SELECT COUNT(*) as count FROM gear")->fetch();
    echo "User gear items in database: " . $result['count'] . "\n";
    
    // Test if we can query packing lists
    $result = $pdo->query("SELECT COUNT(*) as count FROM packing_lists")->fetch();
    echo "Packing lists in database: " . $result['count'] . "\n";
    
    // Test if we can query packing list items
    $result = $pdo->query("SELECT COUNT(*) as count FROM packing_list_items")->fetch();
    echo "Packing list items in database: " . $result['count'] . "\n";
    
    // Test sample gear search query
    echo "\nTesting gear search query...\n";
    $result = $pdo->query("
        SELECT gi.name, gi.brand_example, gi.weight_g 
        FROM gear_items gi 
        WHERE gi.name LIKE '%tent%' 
        LIMIT 5
    ");
    
    while ($row = $result->fetch()) {
        echo "- " . $row['name'] . " by " . ($row['brand_example'] ?? 'Unknown') . " (" . $row['weight_g'] . "g)\n";
    }
    
    echo "\nAPI compatibility test completed successfully!\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}