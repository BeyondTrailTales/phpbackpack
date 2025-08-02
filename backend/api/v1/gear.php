<?php
/**
 * Gear Management Endpoints
 * 
 * Handles user gear inventory and gear database
 */

// Prevent direct access
if (!defined('API_ACCESS')) {
    http_response_code(403);
    die('Direct access not permitted');
}

use BeyondTrailTales\Core\Database;
use BeyondTrailTales\Core\Response;
use BeyondTrailTales\Core\Auth;

$db = Database::getInstance();
$auth = Auth::getInstance();
$method = $request->getMethod();
$action = $request->getParam('id');

// Authenticate all gear endpoints
if (!$auth->authenticate($request)) {
    Response::unauthorized();
}

$userId = $auth->getUserId();

switch ($method) {
    case 'GET':
        if ($action) {
            // Get specific gear item
            handleGetGearItem($db, $userId, $action);
        } else {
            // Get all user gear or search gear database
            if ($request->getQuery('search')) {
                handleSearchGearDatabase($db, $request);
            } else {
                handleGetUserGear($db, $userId, $request);
            }
        }
        break;
        
    case 'POST':
        handleCreateGear($db, $userId, $request);
        break;
        
    case 'PUT':
        if (!$action) {
            Response::error('Gear ID is required', 'MISSING_ID');
        }
        handleUpdateGear($db, $userId, $action, $request);
        break;
        
    case 'DELETE':
        if (!$action) {
            Response::error('Gear ID is required', 'MISSING_ID');
        }
        handleDeleteGear($db, $userId, $action);
        break;
        
    default:
        Response::methodNotAllowed(['GET', 'POST', 'PUT', 'DELETE']);
}

/**
 * Get user's gear inventory
 */
function handleGetUserGear($db, $userId, $request) {
    $category = $request->getQuery('category');
    
    $conditions = ['user_id = :user_id'];
    $params = ['user_id' => $userId];
    
    if ($category) {
        $conditions[] = 'category = :category';
        $params['category'] = $category;
    }
    
    $gear = $db->select('gear', implode(' AND ', $conditions), $params);
    
    // Calculate statistics
    $stats = [
        'total_items' => count($gear),
        'total_weight' => array_sum(array_column($gear, 'weight')),
        'total_value' => array_sum(array_column($gear, 'price')),
        'categories' => array_unique(array_column($gear, 'category'))
    ];
    
    Response::success([
        'gear' => $gear,
        'stats' => $stats
    ]);
}

/**
 * Get specific gear item
 */
function handleGetGearItem($db, $userId, $gearId) {
    $item = $db->select('gear', 'id = :id AND user_id = :user_id', [
        'id' => $gearId,
        'user_id' => $userId
    ], ['single' => true]);
    
    if (!$item) {
        Response::notFound('Gear item not found');
    }
    
    Response::success($item);
}

/**
 * Search gear database
 */
function handleSearchGearDatabase($db, $request) {
    $search = $request->getQuery('search');
    $category = $request->getQuery('category');
    $limit = min(100, $request->getQuery('limit', 50));
    
    // Search in gear_items table (pre-populated gear database)
    $conditions = [];
    $params = [];
    
    if ($search) {
        $conditions[] = "(name LIKE :search OR brand_example LIKE :search OR description LIKE :search)";
        $params['search'] = "%$search%";
    }
    
    if ($category) {
        // Map category to category_id from gear_categories table
        $categoryMap = [
            'shelter' => 1, 'sleep_system' => 2, 'backpack' => 3, 'clothing' => 4, 'footwear' => 5,
            'cooking' => 6, 'water' => 7, 'navigation' => 8, 'safety' => 9, 'tools' => 10,
            'hygiene' => 11, 'electronics' => 12, 'other' => 13
        ];
        if (isset($categoryMap[$category])) {
            $conditions[] = 'category_id = :category_id';
            $params['category_id'] = $categoryMap[$category];
        }
    }
    
    $where = $conditions ? implode(' AND ', $conditions) : '1=1';
    
    // Check if gear_items table exists
    $tables = $db->query("SHOW TABLES LIKE 'gear_items'")->fetchAll();
    
    if (count($tables) > 0) {
        $items = $db->select('gear_items', $where, $params, ['limit' => $limit]);
    } else {
        // Return sample gear items if table doesn't exist
        $items = getSampleGearItems($category, $search);
    }
    
    Response::success([
        'items' => $items,
        'total' => count($items)
    ]);
}

/**
 * Create new gear item
 */
function handleCreateGear($db, $userId, $request) {
    $data = $request->getBody();
    
    // Validate required fields
    $required = ['name', 'category', 'weight'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            Response::error("$field is required", 'MISSING_FIELD');
        }
    }
    
    // Validate category
    $validCategories = ['shelter', 'sleep_system', 'cooking', 'clothing', 'footwear', 
                       'backpack', 'navigation', 'safety', 'hygiene', 'electronics', 
                       'food', 'water', 'first_aid', 'tools', 'other'];
    
    if (!in_array($data['category'], $validCategories)) {
        Response::error('Invalid category', 'INVALID_CATEGORY');
    }
    
    try {
        $gearId = $db->insert('gear', [
            'user_id' => $userId,
            'name' => $data['name'],
            'category' => $data['category'],
            'weight' => $data['weight'],
            'brand' => $data['brand'] ?? null,
            'model' => $data['model'] ?? null,
            'purchase_date' => $data['purchase_date'] ?? null,
            'price' => $data['price'] ?? null,
            'condition_status' => $data['condition_status'] ?? 'good',
            'notes' => $data['notes'] ?? null,
            'is_consumable' => $data['is_consumable'] ?? false,
            'is_favorite' => $data['is_favorite'] ?? false
        ]);
        
        $gear = $db->select('gear', 'id = :id', ['id' => $gearId], ['single' => true]);
        
        Response::created($gear, 'Gear item created successfully');
        
    } catch (Exception $e) {
        Response::serverError('Failed to create gear item');
    }
}

/**
 * Update gear item
 */
function handleUpdateGear($db, $userId, $gearId, $request) {
    // Check ownership
    $item = $db->select('gear', 'id = :id AND user_id = :user_id', [
        'id' => $gearId,
        'user_id' => $userId
    ], ['single' => true]);
    
    if (!$item) {
        Response::notFound('Gear item not found');
    }
    
    $data = $request->getBody();
    $updates = [];
    
    // Allowed update fields
    $allowedFields = ['name', 'category', 'weight', 'brand', 'model', 
                     'purchase_date', 'price', 'condition_status', 'notes', 'is_consumable', 'is_favorite'];
    
    foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
            $updates[$field] = $data[$field];
        }
    }
    
    if (empty($updates)) {
        Response::error('No fields to update', 'NO_UPDATES');
    }
    
    try {
        $db->update('gear', $updates, 'id = :id', ['id' => $gearId]);
        
        $updatedGear = $db->select('gear', 'id = :id', ['id' => $gearId], ['single' => true]);
        
        Response::success($updatedGear, 'Gear item updated successfully');
        
    } catch (Exception $e) {
        Response::serverError('Failed to update gear item');
    }
}

/**
 * Delete gear item
 */
function handleDeleteGear($db, $userId, $gearId) {
    // Check ownership
    $item = $db->select('gear', 'id = :id AND user_id = :user_id', [
        'id' => $gearId,
        'user_id' => $userId
    ], ['single' => true]);
    
    if (!$item) {
        Response::notFound('Gear item not found');
    }
    
    try {
        // Remove from any packing lists first
        $db->delete('packing_list_items', 'gear_id = :gear_id', ['gear_id' => $gearId]);
        
        // Delete the gear item
        $db->delete('gear', 'id = :id', ['id' => $gearId]);
        
        Response::success(null, 'Gear item deleted successfully');
        
    } catch (Exception $e) {
        Response::serverError('Failed to delete gear item');
    }
}

/**
 * Get sample gear items for when database is empty
 */
function getSampleGearItems($category = null, $search = null) {
    $items = [
        // Shelter
        ['id' => 'sample-1', 'name' => 'Big Agnes Copper Spur HV UL2', 'category' => 'shelter', 'weight' => 1190, 'brand' => 'Big Agnes', 'price' => 449.95],
        ['id' => 'sample-2', 'name' => 'MSR Hubba Hubba NX 2', 'category' => 'shelter', 'weight' => 1720, 'brand' => 'MSR', 'price' => 449.95],
        
        // Sleep System
        ['id' => 'sample-3', 'name' => 'Enlightened Equipment Revelation 20°', 'category' => 'sleep_system', 'weight' => 624, 'brand' => 'Enlightened Equipment', 'price' => 325],
        ['id' => 'sample-4', 'name' => 'Therm-a-Rest NeoAir XLite', 'category' => 'sleep_system', 'weight' => 355, 'brand' => 'Therm-a-Rest', 'price' => 199.95],
        
        // Cooking
        ['id' => 'sample-5', 'name' => 'MSR PocketRocket 2', 'category' => 'cooking', 'weight' => 73, 'brand' => 'MSR', 'price' => 49.95],
        ['id' => 'sample-6', 'name' => 'Toaks Titanium 750ml Pot', 'category' => 'cooking', 'weight' => 86, 'brand' => 'Toaks', 'price' => 34.95],
        
        // Backpack
        ['id' => 'sample-7', 'name' => 'Osprey Atmos AG 65', 'category' => 'backpack', 'weight' => 2130, 'brand' => 'Osprey', 'price' => 270],
        ['id' => 'sample-8', 'name' => 'Gregory Baltoro 65', 'category' => 'backpack', 'weight' => 2290, 'brand' => 'Gregory', 'price' => 329.95],
        
        // Water
        ['id' => 'sample-9', 'name' => 'Sawyer Squeeze Water Filter', 'category' => 'water', 'weight' => 85, 'brand' => 'Sawyer', 'price' => 34.95],
        ['id' => 'sample-10', 'name' => 'Katadyn BeFree 1L', 'category' => 'water', 'weight' => 63, 'brand' => 'Katadyn', 'price' => 39.95],
    ];
    
    // Filter by category if specified
    if ($category) {
        $items = array_filter($items, function($item) use ($category) {
            return $item['category'] === $category;
        });
    }
    
    // Filter by search if specified
    if ($search) {
        $search = strtolower($search);
        $items = array_filter($items, function($item) use ($search) {
            return strpos(strtolower($item['name']), $search) !== false ||
                   strpos(strtolower($item['brand']), $search) !== false ||
                   strpos(strtolower($item['category']), $search) !== false;
        });
    }
    
    return array_values($items);
}