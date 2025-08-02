<?php
/**
 * Packing Lists Management Endpoints
 * 
 * Handles trip packing lists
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

// Authenticate all packing list endpoints
if (!$auth->authenticate($request)) {
    Response::unauthorized();
}

$userId = $auth->getUserId();

switch ($method) {
    case 'GET':
        if ($action) {
            handleGetPackingList($db, $userId, $action);
        } else {
            handleGetPackingLists($db, $userId, $request);
        }
        break;
        
    case 'POST':
        if ($action === 'templates') {
            handleGetPackingTemplates($db);
        } else {
            handleCreatePackingList($db, $userId, $request);
        }
        break;
        
    case 'PUT':
        if (!$action) {
            Response::error('Packing list ID is required', 'MISSING_ID');
        }
        handleUpdatePackingList($db, $userId, $action, $request);
        break;
        
    case 'DELETE':
        if (!$action) {
            Response::error('Packing list ID is required', 'MISSING_ID');
        }
        handleDeletePackingList($db, $userId, $action);
        break;
        
    default:
        Response::methodNotAllowed(['GET', 'POST', 'PUT', 'DELETE']);
}

/**
 * Get all packing lists for user
 */
function handleGetPackingLists($db, $userId, $request) {
    $tripId = $request->getQuery('trip_id');
    
    $conditions = [];
    $params = [];
    
    if ($tripId) {
        $conditions[] = 'trip_id = :trip_id';
        $params['trip_id'] = $tripId;
    }
    
    $where = $conditions ? implode(' AND ', $conditions) : '1=1';
    $lists = $db->select('packing_lists', $where, $params);
    
    // Get items for each list
    foreach ($lists as &$list) {
        $list['items'] = getPackingListItems($db, $list['id']);
        $list['stats'] = calculatePackingListStats($list['items']);
    }
    
    Response::success($lists);
}

/**
 * Get specific packing list
 */
function handleGetPackingList($db, $userId, $listId) {
    // Join with trips to check ownership
    $query = "
        SELECT pl.* 
        FROM packing_lists pl
        JOIN trips t ON pl.trip_id = t.id
        WHERE pl.id = :id AND t.user_id = :user_id
    ";
    
    $list = $db->query($query, [
        'id' => $listId,
        'user_id' => $userId
    ])->fetch();
    
    if (!$list) {
        Response::notFound('Packing list not found');
    }
    
    $list['items'] = getPackingListItems($db, $listId);
    $list['stats'] = calculatePackingListStats($list['items']);
    
    Response::success($list);
}

/**
 * Create new packing list
 */
function handleCreatePackingList($db, $userId, $request) {
    $data = $request->getBody();
    
    if (empty($data['name'])) {
        Response::error('Name is required', 'MISSING_NAME');
    }
    
    try {
        $db->beginTransaction();
        
        // Verify trip ownership first
        if (empty($data['trip_id'])) {
            Response::error('Trip ID is required', 'MISSING_TRIP_ID');
        }
        
        $trip = $db->select('trips', 'id = :id AND user_id = :user_id', [
            'id' => $data['trip_id'],
            'user_id' => $userId
        ], ['single' => true]);
        
        if (!$trip) {
            Response::error('Trip not found or access denied', 'TRIP_NOT_FOUND');
        }
        
        // Create packing list
        $listId = $db->insert('packing_lists', [
            'trip_id' => $data['trip_id'],
            'name' => $data['name']
        ]);
        
        // Add items if provided
        if (!empty($data['items'])) {
            foreach ($data['items'] as $item) {
                $db->insert('packing_list_items', [
                    'packing_list_id' => $listId,
                    'user_gear_id' => $item['user_gear_id'] ?? null,
                    'gear_item_id' => $item['gear_item_id'] ?? null,
                    'custom_name' => $item['custom_name'] ?? $item['name'] ?? null,
                    'quantity' => $item['quantity'] ?? 1,
                    'weight_g' => $item['weight_g'] ?? $item['weight'] ?? 0,
                    'weight_oz' => $item['weight_oz'] ?? ($item['weight'] ?? 0) / 28.35,
                    'is_worn' => $item['is_worn'] ?? false,
                    'is_consumable' => $item['is_consumable'] ?? false,
                    'is_checked' => $item['is_checked'] ?? $item['packed'] ?? false,
                    'notes' => $item['notes'] ?? null
                ]);
            }
        }
        
        // Apply template if requested
        if (!empty($data['template'])) {
            applyPackingTemplate($db, $listId, $data['template']);
        }
        
        $db->commit();
        
        // Fetch created list
        $list = $db->select('packing_lists', 'id = :id', ['id' => $listId], ['single' => true]);
        $list['items'] = getPackingListItems($db, $listId);
        $list['stats'] = calculatePackingListStats($list['items']);
        
        Response::created($list, 'Packing list created successfully');
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Failed to create packing list');
    }
}

/**
 * Update packing list
 */
function handleUpdatePackingList($db, $userId, $listId, $request) {
    // Check ownership
    $list = $db->select('packing_lists', 'id = :id AND user_id = :user_id', [
        'id' => $listId,
        'user_id' => $userId
    ], ['single' => true]);
    
    if (!$list) {
        Response::notFound('Packing list not found');
    }
    
    $data = $request->getBody();
    
    try {
        $db->beginTransaction();
        
        // Update list metadata if provided
        if (isset($data['name']) || isset($data['description'])) {
            $updates = [];
            if (isset($data['name'])) $updates['name'] = $data['name'];
            if (isset($data['description'])) $updates['description'] = $data['description'];
            
            $db->update('packing_lists', $updates, 'id = :id', ['id' => $listId]);
        }
        
        // Update items if provided
        if (isset($data['items'])) {
            // Remove existing items
            $db->delete('packing_list_items', 'packing_list_id = :list_id', ['list_id' => $listId]);
            
            // Add new items
            foreach ($data['items'] as $item) {
                $db->insert('packing_list_items', [
                    'packing_list_id' => $listId,
                    'gear_id' => $item['gear_id'] ?? null,
                    'name' => $item['name'] ?? null,
                    'category' => $item['category'] ?? 'other',
                    'weight' => $item['weight'] ?? 0,
                    'quantity' => $item['quantity'] ?? 1,
                    'packed' => $item['packed'] ?? false,
                    'notes' => $item['notes'] ?? null
                ]);
            }
        }
        
        $db->commit();
        
        // Fetch updated list
        $list = $db->select('packing_lists', 'id = :id', ['id' => $listId], ['single' => true]);
        $list['items'] = getPackingListItems($db, $listId);
        $list['stats'] = calculatePackingListStats($list['items']);
        
        Response::success($list, 'Packing list updated successfully');
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Failed to update packing list');
    }
}

/**
 * Delete packing list
 */
function handleDeletePackingList($db, $userId, $listId) {
    // Check ownership
    $list = $db->select('packing_lists', 'id = :id AND user_id = :user_id', [
        'id' => $listId,
        'user_id' => $userId
    ], ['single' => true]);
    
    if (!$list) {
        Response::notFound('Packing list not found');
    }
    
    try {
        $db->beginTransaction();
        
        // Delete items first
        $db->delete('packing_list_items', 'packing_list_id = :list_id', ['list_id' => $listId]);
        
        // Delete list
        $db->delete('packing_lists', 'id = :id', ['id' => $listId]);
        
        $db->commit();
        
        Response::success(null, 'Packing list deleted successfully');
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Failed to delete packing list');
    }
}

/**
 * Get packing list items with gear details
 */
function getPackingListItems($db, $listId) {
    $query = "
        SELECT 
            pli.*,
            COALESCE(ug.name, gi.name, pli.custom_name) as name,
            COALESCE(ug.category, 'other') as category,
            COALESCE(pli.weight_g, ug.weight, gi.weight_g) as weight,
            ug.brand,
            ug.model,
            gi.brand_example as gear_brand,
            pli.is_checked as packed
        FROM packing_list_items pli
        LEFT JOIN gear ug ON pli.user_gear_id = ug.id
        LEFT JOIN gear_items gi ON pli.gear_item_id = gi.id
        WHERE pli.packing_list_id = :list_id
        ORDER BY COALESCE(ug.category, 'other'), name
    ";
    
    return $db->query($query, ['list_id' => $listId])->fetchAll();
}

/**
 * Calculate packing list statistics
 */
function calculatePackingListStats($items) {
    $stats = [
        'total_items' => count($items),
        'total_quantity' => 0,
        'total_weight' => 0,
        'base_weight' => 0,
        'packed_items' => 0,
        'packed_weight' => 0,
        'categories' => []
    ];
    
    $consumableCategories = ['food', 'water'];
    
    foreach ($items as $item) {
        $itemWeight = ($item['weight'] ?? 0) * ($item['quantity'] ?? 1);
        
        $stats['total_quantity'] += $item['quantity'] ?? 1;
        $stats['total_weight'] += $itemWeight;
        
        // Base weight excludes consumables and worn items
        if (!in_array($item['category'], $consumableCategories) && !($item['is_worn'] ?? false)) {
            $stats['base_weight'] += $itemWeight;
        }
        
        if ($item['packed'] ?? $item['is_checked'] ?? false) {
            $stats['packed_items'] += $item['quantity'] ?? 1;
            $stats['packed_weight'] += $itemWeight;
        }
        
        $category = $item['category'] ?? 'other';
        if (!isset($stats['categories'][$category])) {
            $stats['categories'][$category] = [
                'items' => 0,
                'weight' => 0
            ];
        }
        
        $stats['categories'][$category]['items']++;
        $stats['categories'][$category]['weight'] += $itemWeight;
    }
    
    $stats['packing_progress'] = $stats['total_quantity'] > 0 
        ? round(($stats['packed_items'] / $stats['total_quantity']) * 100) 
        : 0;
    
    return $stats;
}

/**
 * Apply packing template
 */
function applyPackingTemplate($db, $listId, $template) {
    $templates = [
        'day_hike' => [
            ['category' => 'navigation', 'name' => 'Map and Compass', 'weight' => 100],
            ['category' => 'safety', 'name' => 'First Aid Kit', 'weight' => 200],
            ['category' => 'water', 'name' => 'Water Bottles', 'weight' => 50, 'quantity' => 2],
            ['category' => 'food', 'name' => 'Trail Snacks', 'weight' => 300],
            ['category' => 'clothing', 'name' => 'Rain Jacket', 'weight' => 300],
            ['category' => 'tools', 'name' => 'Multi-tool', 'weight' => 100],
        ],
        'weekend' => [
            ['category' => 'shelter', 'name' => 'Tent', 'weight' => 1500],
            ['category' => 'sleep_system', 'name' => 'Sleeping Bag', 'weight' => 800],
            ['category' => 'sleep_system', 'name' => 'Sleeping Pad', 'weight' => 400],
            ['category' => 'cooking', 'name' => 'Stove', 'weight' => 100],
            ['category' => 'cooking', 'name' => 'Pot', 'weight' => 100],
            ['category' => 'food', 'name' => 'Food (per day)', 'weight' => 700, 'quantity' => 2],
            ['category' => 'water', 'name' => 'Water Filter', 'weight' => 100],
            ['category' => 'clothing', 'name' => 'Extra Clothes', 'weight' => 500],
        ],
        'thru_hike' => [
            ['category' => 'shelter', 'name' => 'Ultralight Tent', 'weight' => 800],
            ['category' => 'sleep_system', 'name' => 'Quilt', 'weight' => 600],
            ['category' => 'sleep_system', 'name' => 'Ultralight Pad', 'weight' => 350],
            ['category' => 'backpack', 'name' => 'Ultralight Pack', 'weight' => 900],
            ['category' => 'cooking', 'name' => 'Canister Stove', 'weight' => 70],
            ['category' => 'water', 'name' => 'Water Treatment', 'weight' => 80],
            ['category' => 'electronics', 'name' => 'Power Bank', 'weight' => 200],
            ['category' => 'hygiene', 'name' => 'Toiletries', 'weight' => 100],
        ]
    ];
    
    if (!isset($templates[$template])) {
        return;
    }
    
    foreach ($templates[$template] as $item) {
        $db->insert('packing_list_items', [
            'packing_list_id' => $listId,
            'custom_name' => $item['name'],
            'quantity' => $item['quantity'] ?? 1,
            'weight_g' => $item['weight'],
            'weight_oz' => $item['weight'] / 28.35,
            'is_checked' => false,
            'is_consumable' => in_array($item['category'], ['food', 'water']),
            'notes' => 'From ' . $template . ' template'
        ]);
    }
}

/**
 * Get available packing templates
 */
function handleGetPackingTemplates($db) {
    $templates = [
        [
            'id' => 'day_hike',
            'name' => 'Day Hike',
            'description' => 'Essential items for a single day hike',
            'estimated_weight' => 1050,
            'item_count' => 6
        ],
        [
            'id' => 'weekend',
            'name' => 'Weekend Backpacking',
            'description' => 'Gear for 2-3 day backpacking trips',
            'estimated_weight' => 4900,
            'item_count' => 8
        ],
        [
            'id' => 'thru_hike',
            'name' => 'Thru-Hike',
            'description' => 'Ultralight setup for long-distance hiking',
            'estimated_weight' => 3200,
            'item_count' => 8
        ],
        [
            'id' => 'car_camping',
            'name' => 'Car Camping',
            'description' => 'Comfort-focused gear when weight is not a concern',
            'estimated_weight' => 10000,
            'item_count' => 12
        ]
    ];
    
    Response::success($templates);
}