<?php
/**
 * Demo User Seeder
 * Creates a demo user account for testing
 */

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Auth.php';

use BeyondTrailTales\Core\Database;
use BeyondTrailTales\Core\Auth;

// Load config
$configFile = __DIR__ . '/../../config/database.php';
if (!file_exists($configFile)) {
    die("Database configuration not found. Please copy config/database.example.php to config/database.php and configure it.\n");
}

$config = require $configFile;

try {
    // Initialize database
    $db = Database::getInstance();
    $auth = Auth::getInstance();
    
    // Demo user data
    $demoEmail = 'demo@beyondtrailtales.com';
    $demoPassword = 'demo123';
    $demoName = 'Demo User';
    
    // Check if demo user already exists
    $existingUser = $db->select('users', 'email = :email', ['email' => $demoEmail], ['single' => true]);
    
    if ($existingUser) {
        echo "Demo user already exists. Updating password...\n";
        
        // Update the password
        $db->update('users', [
            'password_hash' => $auth->hashPassword($demoPassword),
            'is_active' => 1,
            'email_verified' => 1
        ], 'id = :id', ['id' => $existingUser['id']]);
        
        echo "Demo user password updated successfully!\n";
    } else {
        echo "Creating demo user...\n";
        
        // Create demo user
        $userId = $db->insert('users', [
            'email' => $demoEmail,
            'password_hash' => $auth->hashPassword($demoPassword),
            'name' => $demoName,
            'experience_level' => 'intermediate',
            'preferred_units' => 'metric',
            'email_verified' => 1,
            'is_active' => 1,
            'bio' => 'This is a demo account for testing BeyondTrailTales features.',
            'location' => 'Pacific Northwest, USA'
        ]);
        
        echo "Demo user created successfully!\n";
        
        // Create some sample data for the demo user
        echo "Creating sample trips for demo user...\n";
        
        // Sample trip 1
        $tripId1 = $db->insert('trips', [
            'user_id' => $userId,
            'name' => 'Weekend Backpacking at Mount Rainier',
            'destination' => 'Mount Rainier National Park',
            'start_date' => date('Y-m-d', strtotime('+7 days')),
            'end_date' => date('Y-m-d', strtotime('+9 days')),
            'duration' => 3,
            'trip_type' => 'backpacking',
            'difficulty' => 'intermediate',
            'distance' => 25.5,
            'elevation_gain' => 1200,
            'description' => 'A beautiful weekend loop through alpine meadows and glacial valleys.',
            'status' => 'planning'
        ]);
        
        // Sample trip 2
        $tripId2 = $db->insert('trips', [
            'user_id' => $userId,
            'name' => 'Day Hike to Rattlesnake Ledge',
            'destination' => 'Rattlesnake Mountain',
            'start_date' => date('Y-m-d', strtotime('+2 days')),
            'end_date' => date('Y-m-d', strtotime('+2 days')),
            'duration' => 1,
            'trip_type' => 'day_hike',
            'difficulty' => 'easy',
            'distance' => 4,
            'elevation_gain' => 350,
            'description' => 'Popular day hike with stunning views of the valley.',
            'status' => 'planning'
        ]);
        
        echo "Sample trips created!\n";
        
        // Create some gear items
        echo "Creating sample gear for demo user...\n";
        
        $gearItems = [
            ['name' => 'Osprey Atmos 65 Backpack', 'category' => 'backpack', 'weight' => 2100, 'quantity' => 1],
            ['name' => 'Big Agnes Copper Spur HV UL2', 'category' => 'shelter', 'weight' => 1190, 'quantity' => 1],
            ['name' => 'Enlightened Equipment Revelation 20°', 'category' => 'sleep_system', 'weight' => 624, 'quantity' => 1],
            ['name' => 'Therm-a-Rest NeoAir XLite', 'category' => 'sleep_system', 'weight' => 355, 'quantity' => 1],
            ['name' => 'MSR PocketRocket 2', 'category' => 'cooking', 'weight' => 73, 'quantity' => 1],
            ['name' => 'Toaks Titanium 750ml Pot', 'category' => 'cooking', 'weight' => 86, 'quantity' => 1],
            ['name' => 'Sawyer Squeeze Water Filter', 'category' => 'water', 'weight' => 85, 'quantity' => 1],
            ['name' => 'Black Diamond Spot 350 Headlamp', 'category' => 'navigation', 'weight' => 86, 'quantity' => 1],
            ['name' => 'Garmin InReach Mini 2', 'category' => 'electronics', 'weight' => 100, 'quantity' => 1],
            ['name' => 'First Aid Kit', 'category' => 'first_aid', 'weight' => 200, 'quantity' => 1]
        ];
        
        foreach ($gearItems as $gear) {
            $db->insert('gear', array_merge($gear, [
                'user_id' => $userId,
                'description' => 'Essential gear for backpacking trips',
                'purchase_date' => date('Y-m-d', strtotime('-' . rand(30, 365) . ' days')),
                'condition' => 'good'
            ]));
        }
        
        echo "Sample gear created!\n";
    }
    
    echo "\n✅ Demo account is ready!\n";
    echo "Email: $demoEmail\n";
    echo "Password: $demoPassword\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}