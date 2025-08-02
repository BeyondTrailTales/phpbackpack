<?php
/**
 * Create gear and packing list tables
 * 
 * Run this script to create the necessary database tables for the gear and packing functionality
 */

// Allow direct access for this migration script
define('API_ACCESS', true);

require_once __DIR__ . '/config/database.php';

try {
    $pdo = new PDO(getDatabaseDSN(), DB_USER, DB_PASS, PDO_OPTIONS);
    echo "Connected to database successfully.\n";

    // Create gear table for user's personal gear inventory
    $gearTable = "
        CREATE TABLE IF NOT EXISTS gear (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            name VARCHAR(255) NOT NULL,
            category ENUM(
                'shelter', 'sleep_system', 'cooking', 'clothing', 'footwear',
                'backpack', 'navigation', 'safety', 'hygiene', 'electronics',
                'food', 'water', 'first_aid', 'tools', 'other'
            ) NOT NULL DEFAULT 'other',
            weight INT NOT NULL DEFAULT 0 COMMENT 'Weight in grams',
            brand VARCHAR(100) NULL,
            model VARCHAR(100) NULL,
            purchase_date DATE NULL,
            price DECIMAL(10,2) NULL,
            condition_status ENUM('excellent', 'good', 'fair', 'poor') DEFAULT 'good',
            notes TEXT NULL,
            quantity INT NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX idx_user_id (user_id),
            INDEX idx_category (category),
            INDEX idx_name (name),
            
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";

    // Create packing_lists table for trip-specific packing lists
    $packingListsTable = "
        CREATE TABLE IF NOT EXISTS packing_lists (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            trip_id INT NULL,
            name VARCHAR(255) NOT NULL,
            description TEXT NULL,
            template_type ENUM('day_hike', 'weekend', 'thru_hike', 'car_camping') NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX idx_user_id (user_id),
            INDEX idx_trip_id (trip_id),
            INDEX idx_template_type (template_type),
            
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";

    // Create packing_list_items table for items in packing lists
    $packingListItemsTable = "
        CREATE TABLE IF NOT EXISTS packing_list_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            packing_list_id INT NOT NULL,
            gear_id INT NULL COMMENT 'Reference to user gear if applicable',
            name VARCHAR(255) NOT NULL,
            category ENUM(
                'shelter', 'sleep_system', 'cooking', 'clothing', 'footwear',
                'backpack', 'navigation', 'safety', 'hygiene', 'electronics',
                'food', 'water', 'first_aid', 'tools', 'other'
            ) NOT NULL DEFAULT 'other',
            weight INT NOT NULL DEFAULT 0 COMMENT 'Weight in grams',
            quantity INT NOT NULL DEFAULT 1,
            packed BOOLEAN NOT NULL DEFAULT FALSE,
            notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            INDEX idx_packing_list_id (packing_list_id),
            INDEX idx_gear_id (gear_id),
            INDEX idx_category (category),
            INDEX idx_packed (packed),
            
            FOREIGN KEY (packing_list_id) REFERENCES packing_lists(id) ON DELETE CASCADE,
            FOREIGN KEY (gear_id) REFERENCES gear(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";

    // Optional: Create gear_items table for pre-populated gear database
    $gearItemsTable = "
        CREATE TABLE IF NOT EXISTS gear_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            category ENUM(
                'shelter', 'sleep_system', 'cooking', 'clothing', 'footwear',
                'backpack', 'navigation', 'safety', 'hygiene', 'electronics',
                'food', 'water', 'first_aid', 'tools', 'other'
            ) NOT NULL DEFAULT 'other',
            subcategory VARCHAR(100) NULL,
            weight INT NOT NULL DEFAULT 0 COMMENT 'Weight in grams',
            brand VARCHAR(100) NULL,
            model VARCHAR(100) NULL,
            price DECIMAL(10,2) NULL,
            description TEXT NULL,
            features JSON NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            
            INDEX idx_category (category),
            INDEX idx_subcategory (subcategory),
            INDEX idx_brand (brand),
            FULLTEXT idx_search (name, brand, model, description)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";

    // Execute table creation
    echo "Creating gear table...\n";
    $pdo->exec($gearTable);
    echo "✓ Gear table created successfully.\n";

    echo "Creating packing_lists table...\n";
    $pdo->exec($packingListsTable);
    echo "✓ Packing lists table created successfully.\n";

    echo "Creating packing_list_items table...\n";
    $pdo->exec($packingListItemsTable);
    echo "✓ Packing list items table created successfully.\n";

    echo "Creating gear_items table (optional gear database)...\n";
    $pdo->exec($gearItemsTable);
    echo "✓ Gear items table created successfully.\n";

    // Insert some sample gear items
    echo "Inserting sample gear items...\n";
    $sampleGear = [
        // Shelter
        ['Big Agnes Copper Spur HV UL2', 'shelter', 'tent', 1190, 'Big Agnes', 'Copper Spur HV UL2', 449.95, 'Ultralight 2-person tent'],
        ['MSR Hubba Hubba NX 2', 'shelter', 'tent', 1720, 'MSR', 'Hubba Hubba NX 2', 449.95, 'Reliable 2-person backpacking tent'],
        ['Tarp Tent Double Rainbow', 'shelter', 'tent', 1020, 'Tarp Tent', 'Double Rainbow', 285.00, 'Single-wall ultralight tent'],
        
        // Sleep System
        ['Enlightened Equipment Revelation 20°', 'sleep_system', 'quilt', 624, 'Enlightened Equipment', 'Revelation 20°', 325.00, 'Down quilt sleeping bag'],
        ['Therm-a-Rest NeoAir XLite', 'sleep_system', 'pad', 355, 'Therm-a-Rest', 'NeoAir XLite', 199.95, 'Ultralight inflatable sleeping pad'],
        ['Sea to Summit Spark SpI', 'sleep_system', 'bag', 550, 'Sea to Summit', 'Spark SpI', 329.95, 'Ultralight down sleeping bag'],
        
        // Cooking
        ['MSR PocketRocket 2', 'cooking', 'stove', 73, 'MSR', 'PocketRocket 2', 49.95, 'Ultralight canister stove'],
        ['Jetboil Flash', 'cooking', 'system', 441, 'Jetboil', 'Flash', 109.95, 'All-in-one cooking system'],
        ['Toaks Titanium 750ml Pot', 'cooking', 'pot', 86, 'Toaks', 'Titanium 750ml', 34.95, 'Lightweight titanium pot'],
        
        // Backpacks
        ['Osprey Atmos AG 65', 'backpack', 'pack', 2130, 'Osprey', 'Atmos AG 65', 270.00, 'Anti-Gravity suspension system'],
        ['Gregory Baltoro 65', 'backpack', 'pack', 2290, 'Gregory', 'Baltoro 65', 329.95, 'Comfortable load-hauling pack'],
        ['Hyperlite Mountain Gear 2400 Southwest', 'backpack', 'pack', 794, 'Hyperlite Mountain Gear', '2400 Southwest', 345.00, 'Ultralight frameless pack'],
        
        // Water
        ['Sawyer Squeeze Water Filter', 'water', 'filter', 85, 'Sawyer', 'Squeeze', 34.95, 'Inline water filter system'],
        ['Katadyn BeFree 1L', 'water', 'filter', 63, 'Katadyn', 'BeFree 1L', 39.95, 'Collapsible water filter bottle'],
        ['Platypus Big Zip EVO 3L', 'water', 'reservoir', 159, 'Platypus', 'Big Zip EVO 3L', 49.95, 'Hydration reservoir'],
        
        // Navigation & Safety
        ['Garmin inReach Mini', 'electronics', 'gps', 100, 'Garmin', 'inReach Mini', 349.99, 'Satellite communicator'],
        ['Silva Ranger 2.0', 'navigation', 'compass', 47, 'Silva', 'Ranger 2.0', 39.95, 'Precision baseplate compass'],
        ['Adventure Medical Kits Ultralight .7', 'first_aid', 'kit', 170, 'Adventure Medical Kits', 'Ultralight .7', 29.95, 'Compact first aid kit']
    ];

    $stmt = $pdo->prepare("
        INSERT INTO gear_items (name, category, subcategory, weight, brand, model, price, description) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($sampleGear as $item) {
        $stmt->execute($item);
    }

    echo "✓ Sample gear items inserted successfully.\n";
    echo "\nDatabase setup completed successfully!\n";
    echo "\nTables created:\n";
    echo "- gear (user's personal gear inventory)\n";
    echo "- packing_lists (trip packing lists)\n";
    echo "- packing_list_items (items in packing lists)\n";
    echo "- gear_items (searchable gear database)\n";

} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}