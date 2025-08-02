<?php
/**
 * Backpack Management Endpoints
 * 
 * Handles backpack configurations, sections, and smart packing features
 */

// Prevent direct access
if (!defined('API_ACCESS')) {
    http_response_code(403);
    die('Direct access not permitted');
}

use BeyondTrailTales\Core\Database;
use BeyondTrailTales\Core\Response;
use BeyondTrailTales\Core\Auth;
require_once __DIR__ . '/../../Utils/FluentValidator.php';
use BeyondTrailTales\Utils\Validator;

$db = Database::getInstance();
$auth = Auth::getInstance();
$method = $request->getMethod();
$action = $request->getParam('id');
$subAction = $request->getParam('sub_action');

// Authenticate all backpack endpoints
if (!$auth->authenticate($request)) {
    Response::unauthorized();
}

$userId = $auth->getUserId();

switch ($method) {
    case 'GET':
        if ($action === 'templates') {
            handleGetBackpackTemplates($db);
        } elseif ($action && $subAction === 'suggestions') {
            handleGetPackingSuggestions($db, $userId, $action);
        } elseif ($action) {
            handleGetBackpack($db, $userId, $action);
        } else {
            handleGetBackpacks($db, $userId, $request);
        }
        break;
        
    case 'POST':
        if ($action && $subAction === 'duplicate') {
            handleDuplicateBackpack($db, $userId, $action, $request);
        } elseif ($action === 'from-template') {
            $templateId = $request->getParam('template_id');
            handleCreateFromTemplate($db, $userId, $templateId, $request);
        } else {
            handleCreateBackpack($db, $userId, $request);
        }
        break;
        
    case 'PUT':
        if (!$action) {
            Response::error('Backpack ID is required', 'MISSING_ID');
        }
        handleUpdateBackpack($db, $userId, $action, $request);
        break;
        
    case 'DELETE':
        if (!$action) {
            Response::error('Backpack ID is required', 'MISSING_ID');
        }
        handleDeleteBackpack($db, $userId, $action);
        break;
        
    default:
        Response::methodNotAllowed(['GET', 'POST', 'PUT', 'DELETE']);
}

/**
 * Get all backpack configurations for user
 */
function handleGetBackpacks($db, $userId, $request) {
    $type = $request->getQuery('type');
    $includeItems = $request->getQuery('include_items') === 'true';
    
    $conditions = ['user_id = :user_id'];
    $params = ['user_id' => $userId];
    
    if ($type) {
        $conditions[] = 'type = :type';
        $params['type'] = $type;
    }
    
    $where = implode(' AND ', $conditions);
    $backpacks = $db->select('backpack_configurations', $where, $params, [
        'order_by' => 'last_used DESC, updated_at DESC'
    ]);
    
    foreach ($backpacks as &$backpack) {
        $backpack['sections'] = getBackpackSections($db, $backpack['id']);
        
        if ($includeItems) {
            $backpack['items'] = getBackpackItems($db, $backpack['id']);
            $backpack['stats'] = calculateBackpackStats($backpack['items']);
        } else {
            $backpack['stats'] = [
                'total_items' => $backpack['total_items'],
                'total_weight' => $backpack['total_weight']
            ];
        }
    }
    
    Response::success($backpacks);
}

/**
 * Get specific backpack with all details
 */
function handleGetBackpack($db, $userId, $backpackId) {
    $backpack = $db->select('backpack_configurations', 
        'id = :id AND user_id = :user_id', 
        ['id' => $backpackId, 'user_id' => $userId], 
        ['single' => true]
    );
    
    if (!$backpack) {
        Response::notFound('Backpack configuration not found');
    }
    
    $backpack['sections'] = getBackpackSections($db, $backpackId);
    $backpack['items'] = getBackpackItems($db, $backpackId);
    $backpack['stats'] = calculateBackpackStats($backpack['items']);
    
    // Update last_used timestamp
    $db->update('backpack_configurations', 
        ['last_used' => date('Y-m-d H:i:s')], 
        'id = :id', 
        ['id' => $backpackId]
    );
    
    Response::success($backpack);
}

/**
 * Create new backpack configuration
 */
function handleCreateBackpack($db, $userId, $request) {
    $data = $request->getBody();
    
    // Validate required fields
    $validator = new Validator($data);
    $validator->required('name', 'Name is required')
             ->string('name', 'Name must be a string')
             ->maxLength('name', 255, 'Name must be less than 255 characters')
             ->required('type', 'Type is required')
             ->in('type', ['day-hike', 'weekend', 'multi-day', 'ultralight', 'winter', 'custom'], 'Invalid backpack type');
    
    if (!$validator->isValid()) {
        Response::error('Validation failed', 'VALIDATION_ERROR', $validator->getErrors());
    }
    
    try {
        $db->beginTransaction();
        
        // Create backpack configuration
        $backpackId = $db->insert('backpack_configurations', [
            'user_id' => $userId,
            'name' => $data['name'],
            'type' => $data['type'],
            'template_id' => $data['template_id'] ?? null,
            'is_template' => $data['is_template'] ?? false,
            'is_public' => $data['is_public'] ?? false
        ]);
        
        // Create default sections
        createDefaultSections($db, $backpackId);
        
        // Add items if provided
        if (!empty($data['items'])) {
            foreach ($data['items'] as $item) {
                addItemToBackpack($db, $backpackId, $item);
            }
        }
        
        // Update totals
        updateBackpackTotals($db, $backpackId);
        
        $db->commit();
        
        // Fetch created backpack
        $backpack = $db->select('backpack_configurations', 'id = :id', ['id' => $backpackId], ['single' => true]);
        $backpack['sections'] = getBackpackSections($db, $backpackId);
        $backpack['items'] = getBackpackItems($db, $backpackId);
        $backpack['stats'] = calculateBackpackStats($backpack['items']);
        
        Response::created($backpack, 'Backpack configuration created successfully');
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Failed to create backpack configuration: ' . $e->getMessage());
    }
}

/**
 * Update backpack configuration
 */
function handleUpdateBackpack($db, $userId, $backpackId, $request) {
    // Check ownership
    $backpack = $db->select('backpack_configurations', 
        'id = :id AND user_id = :user_id', 
        ['id' => $backpackId, 'user_id' => $userId], 
        ['single' => true]
    );
    
    if (!$backpack) {
        Response::notFound('Backpack configuration not found');
    }
    
    $data = $request->getBody();
    
    try {
        $db->beginTransaction();
        
        // Update backpack metadata
        $updates = [];
        if (isset($data['name'])) $updates['name'] = $data['name'];
        if (isset($data['type'])) $updates['type'] = $data['type'];
        if (isset($data['is_template'])) $updates['is_template'] = $data['is_template'];
        if (isset($data['is_public'])) $updates['is_public'] = $data['is_public'];
        
        if (!empty($updates)) {
            $db->update('backpack_configurations', $updates, 'id = :id', ['id' => $backpackId]);
        }
        
        // Update sections if provided
        if (isset($data['sections'])) {
            updateBackpackSections($db, $backpackId, $data['sections']);
        }
        
        // Update items if provided
        if (isset($data['items'])) {
            updateBackpackItems($db, $backpackId, $data['items']);
        }
        
        // Update totals
        updateBackpackTotals($db, $backpackId);
        
        $db->commit();
        
        // Fetch updated backpack
        $backpack = $db->select('backpack_configurations', 'id = :id', ['id' => $backpackId], ['single' => true]);
        $backpack['sections'] = getBackpackSections($db, $backpackId);
        $backpack['items'] = getBackpackItems($db, $backpackId);
        $backpack['stats'] = calculateBackpackStats($backpack['items']);
        
        Response::success($backpack, 'Backpack configuration updated successfully');
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Failed to update backpack configuration: ' . $e->getMessage());
    }
}

/**
 * Delete backpack configuration
 */
function handleDeleteBackpack($db, $userId, $backpackId) {
    // Check ownership
    $backpack = $db->select('backpack_configurations', 
        'id = :id AND user_id = :user_id', 
        ['id' => $backpackId, 'user_id' => $userId], 
        ['single' => true]
    );
    
    if (!$backpack) {
        Response::notFound('Backpack configuration not found');
    }
    
    // Check if backpack is in use by any trips
    $tripsUsing = $db->select('trips', 'backpack_id = :backpack_id', ['backpack_id' => $backpackId]);
    
    if (!empty($tripsUsing)) {
        Response::error('Cannot delete backpack configuration that is in use by trips', 'BACKPACK_IN_USE', [
            'trips_count' => count($tripsUsing)
        ]);
    }
    
    try {
        $db->beginTransaction();
        
        // Delete items (cascade should handle this, but being explicit)
        $db->delete('backpack_items', 'backpack_id = :backpack_id', ['backpack_id' => $backpackId]);
        
        // Delete sections (cascade should handle this, but being explicit)
        $db->delete('backpack_sections', 'backpack_id = :backpack_id', ['backpack_id' => $backpackId]);
        
        // Delete backpack configuration
        $db->delete('backpack_configurations', 'id = :id', ['id' => $backpackId]);
        
        $db->commit();
        
        Response::success(null, 'Backpack configuration deleted successfully');
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Failed to delete backpack configuration: ' . $e->getMessage());
    }
}

/**
 * Duplicate backpack configuration
 */
function handleDuplicateBackpack($db, $userId, $backpackId, $request) {
    // Check ownership of source backpack
    $sourceBackpack = $db->select('backpack_configurations', 
        'id = :id AND user_id = :user_id', 
        ['id' => $backpackId, 'user_id' => $userId], 
        ['single' => true]
    );
    
    if (!$sourceBackpack) {
        Response::notFound('Source backpack configuration not found');
    }
    
    $data = $request->getBody();
    $newName = $data['name'] ?? $sourceBackpack['name'] . ' (Copy)';
    
    try {
        $db->beginTransaction();
        
        // Create new backpack configuration
        $newBackpackId = $db->insert('backpack_configurations', [
            'user_id' => $userId,
            'name' => $newName,
            'type' => $sourceBackpack['type'],
            'template_id' => $sourceBackpack['template_id'],
            'is_template' => $data['is_template'] ?? false,
            'is_public' => $data['is_public'] ?? false
        ]);
        
        // Copy sections
        $sections = getBackpackSections($db, $backpackId);
        $sectionMapping = [];
        
        foreach ($sections as $section) {
            $newSectionId = $db->insert('backpack_sections', [
                'backpack_id' => $newBackpackId,
                'section_type' => $section['section_type'],
                'name' => $section['name'],
                'capacity_percentage' => $section['capacity_percentage'],
                'max_weight' => $section['max_weight'],
                'color' => $section['color'],
                'sort_order' => $section['sort_order']
            ]);
            $sectionMapping[$section['id']] = $newSectionId;
        }
        
        // Copy items
        $items = getBackpackItems($db, $backpackId);
        foreach ($items as $item) {
            $db->insert('backpack_items', [
                'backpack_id' => $newBackpackId,
                'section_id' => $sectionMapping[$item['section_id']],
                'gear_id' => $item['gear_id'],
                'custom_item_name' => $item['custom_item_name'],
                'category' => $item['category'],
                'weight' => $item['weight'],
                'quantity' => $item['quantity'],
                'is_packed' => false, // Reset packed status for copy
                'is_worn' => $item['is_worn'],
                'sort_order' => $item['sort_order'],
                'notes' => $item['notes']
            ]);
        }
        
        // Update totals
        updateBackpackTotals($db, $newBackpackId);
        
        $db->commit();
        
        // Fetch created backpack
        $newBackpack = $db->select('backpack_configurations', 'id = :id', ['id' => $newBackpackId], ['single' => true]);
        $newBackpack['sections'] = getBackpackSections($db, $newBackpackId);
        $newBackpack['items'] = getBackpackItems($db, $newBackpackId);
        $newBackpack['stats'] = calculateBackpackStats($newBackpack['items']);
        
        Response::created($newBackpack, 'Backpack configuration duplicated successfully');
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Failed to duplicate backpack configuration: ' . $e->getMessage());
    }
}

/**
 * Create backpack from template
 */
function handleCreateFromTemplate($db, $userId, $templateId, $request) {
    // Get template
    $template = $db->select('backpack_templates', 'id = :id', ['id' => $templateId], ['single' => true]);
    
    if (!$template) {
        Response::notFound('Backpack template not found');
    }
    
    $data = $request->getBody();
    $name = $data['name'] ?? $template['name'];
    
    try {
        $db->beginTransaction();
        
        // Create backpack configuration
        $backpackId = $db->insert('backpack_configurations', [
            'user_id' => $userId,
            'name' => $name,
            'type' => $template['type'],
            'template_id' => $templateId
        ]);
        
        // Create default sections
        createDefaultSections($db, $backpackId);
        
        // Apply template items based on type
        applyTemplateItems($db, $backpackId, $template['type']);
        
        // Update totals
        updateBackpackTotals($db, $backpackId);
        
        $db->commit();
        
        // Fetch created backpack
        $backpack = $db->select('backpack_configurations', 'id = :id', ['id' => $backpackId], ['single' => true]);
        $backpack['sections'] = getBackpackSections($db, $backpackId);
        $backpack['items'] = getBackpackItems($db, $backpackId);
        $backpack['stats'] = calculateBackpackStats($backpack['items']);
        
        Response::created($backpack, 'Backpack configuration created from template successfully');
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Failed to create backpack from template: ' . $e->getMessage());
    }
}

/**
 * Get available backpack templates
 */
function handleGetBackpackTemplates($db) {
    $templates = $db->select('backpack_templates', '1=1', [], [
        'order_by' => 'is_system_template DESC, name ASC'
    ]);
    
    // Add estimated stats for each template
    foreach ($templates as &$template) {
        $template['estimated_stats'] = getTemplateEstimatedStats($template['type']);
    }
    
    Response::success($templates);
}

/**
 * Get packing suggestions for backpack
 */
function handleGetPackingSuggestions($db, $userId, $backpackId) {
    $backpack = $db->select('backpack_configurations', 
        'id = :id AND user_id = :user_id', 
        ['id' => $backpackId, 'user_id' => $userId], 
        ['single' => true]
    );
    
    if (!$backpack) {
        Response::notFound('Backpack configuration not found');
    }
    
    // Get user's gear inventory
    $userGear = $db->select('gear', 'user_id = :user_id', ['user_id' => $userId]);
    $currentItems = getBackpackItems($db, $backpackId);
    
    // Generate suggestions based on backpack type and missing categories
    $suggestions = generatePackingSuggestions($backpack['type'], $userGear, $currentItems);
    
    Response::success($suggestions);
}

// Helper Functions

/**
 * Get backpack sections
 */
function getBackpackSections($db, $backpackId) {
    return $db->select('backpack_sections', 
        'backpack_id = :backpack_id', 
        ['backpack_id' => $backpackId], 
        ['order_by' => 'sort_order ASC']
    );
}

/**
 * Get backpack items with gear details
 */
function getBackpackItems($db, $backpackId) {
    $query = "
        SELECT 
            bi.*,
            bs.section_type,
            bs.name as section_name,
            bs.color as section_color,
            COALESCE(g.name, bi.custom_item_name) as item_name,
            g.brand,
            g.model,
            g.image_url
        FROM backpack_items bi
        JOIN backpack_sections bs ON bi.section_id = bs.id
        LEFT JOIN gear g ON bi.gear_id = g.id
        WHERE bi.backpack_id = :backpack_id
        ORDER BY bs.sort_order ASC, bi.sort_order ASC, bi.created_at ASC
    ";
    
    return $db->query($query, ['backpack_id' => $backpackId])->fetchAll();
}

/**
 * Calculate backpack statistics
 */
function calculateBackpackStats($items) {
    $stats = [
        'total_items' => count($items),
        'total_quantity' => 0,
        'total_weight' => 0,
        'base_weight' => 0,
        'packed_items' => 0,
        'packed_weight' => 0,
        'sections' => [],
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
        
        if ($item['is_packed'] ?? false) {
            $stats['packed_items'] += $item['quantity'] ?? 1;
            $stats['packed_weight'] += $itemWeight;
        }
        
        // Section stats
        $sectionType = $item['section_type'] ?? 'unknown';
        if (!isset($stats['sections'][$sectionType])) {
            $stats['sections'][$sectionType] = [
                'items' => 0,
                'weight' => 0,
                'name' => $item['section_name'] ?? $sectionType,
                'color' => $item['section_color'] ?? '#3b82f6'
            ];
        }
        $stats['sections'][$sectionType]['items']++;
        $stats['sections'][$sectionType]['weight'] += $itemWeight;
        
        // Category stats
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
 * Create default sections for backpack
 */
function createDefaultSections($db, $backpackId) {
    $defaultSections = [
        ['type' => 'topLid', 'name' => 'Top Lid', 'capacity' => 15, 'color' => '#3b82f6', 'order' => 1],
        ['type' => 'frontPocket', 'name' => 'Front Pocket', 'capacity' => 10, 'color' => '#f59e0b', 'order' => 2],
        ['type' => 'sidePockets', 'name' => 'Side Pockets', 'capacity' => 15, 'color' => '#8b5cf6', 'order' => 3],
        ['type' => 'mainBody', 'name' => 'Main Body', 'capacity' => 50, 'color' => '#10b981', 'order' => 4],
        ['type' => 'bottom', 'name' => 'Bottom', 'capacity' => 10, 'color' => '#ef4444', 'order' => 5]
    ];
    
    foreach ($defaultSections as $section) {
        $db->insert('backpack_sections', [
            'backpack_id' => $backpackId,
            'section_type' => $section['type'],
            'name' => $section['name'],
            'capacity_percentage' => $section['capacity'],
            'color' => $section['color'],
            'sort_order' => $section['order']
        ]);
    }
}

/**
 * Update backpack totals
 */
function updateBackpackTotals($db, $backpackId) {
    $query = "
        UPDATE backpack_configurations 
        SET 
            total_weight = COALESCE((
                SELECT SUM(weight * quantity) 
                FROM backpack_items 
                WHERE backpack_id = :backpack_id
            ), 0),
            total_items = COALESCE((
                SELECT COUNT(*) 
                FROM backpack_items 
                WHERE backpack_id = :backpack_id
            ), 0),
            updated_at = CURRENT_TIMESTAMP
        WHERE id = :backpack_id
    ";
    
    $db->query($query, ['backpack_id' => $backpackId]);
}

/**
 * Add item to backpack with smart section assignment
 */
function addItemToBackpack($db, $backpackId, $itemData) {
    // Get appropriate section for this item
    $sectionId = getOptimalSectionForItem($db, $backpackId, $itemData);
    
    return $db->insert('backpack_items', [
        'backpack_id' => $backpackId,
        'section_id' => $sectionId,
        'gear_id' => $itemData['gear_id'] ?? null,
        'custom_item_name' => $itemData['custom_item_name'] ?? $itemData['name'] ?? null,
        'category' => $itemData['category'] ?? 'other',
        'weight' => $itemData['weight'] ?? 0,
        'quantity' => $itemData['quantity'] ?? 1,
        'is_packed' => $itemData['is_packed'] ?? false,
        'is_worn' => $itemData['is_worn'] ?? false,
        'sort_order' => $itemData['sort_order'] ?? 0,
        'notes' => $itemData['notes'] ?? null
    ]);
}

/**
 * Get optimal section for item based on category and usage
 */
function getOptimalSectionForItem($db, $backpackId, $itemData) {
    $category = $itemData['category'] ?? 'other';
    
    // Smart section assignment logic
    $sectionTypeMap = [
        'food' => 'topLid',
        'first_aid' => 'topLid',
        'electronics' => 'topLid',
        'navigation' => 'frontPocket',
        'safety' => 'frontPocket',
        'tools' => 'frontPocket',
        'water' => 'sidePockets',
        'cooking' => 'sidePockets',
        'shelter' => 'bottom',
        'sleep_system' => 'bottom',
        'clothing' => 'mainBody',
        'hygiene' => 'mainBody',
        'footwear' => 'mainBody',
        'backpack' => 'mainBody'
    ];
    
    $targetSectionType = $sectionTypeMap[$category] ?? 'mainBody';
    
    // Get the section ID for this section type
    $section = $db->select('backpack_sections', 
        'backpack_id = :backpack_id AND section_type = :section_type', 
        ['backpack_id' => $backpackId, 'section_type' => $targetSectionType], 
        ['single' => true]
    );
    
    return $section ? $section['id'] : null;
}

/**
 * Apply template items based on backpack type
 */
function applyTemplateItems($db, $backpackId, $type) {
    $templates = getTemplateItemsByType($type);
    
    foreach ($templates as $item) {
        addItemToBackpack($db, $backpackId, $item);
    }
}

/**
 * Get template items by backpack type
 */
function getTemplateItemsByType($type) {
    $templates = [
        'day-hike' => [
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
        'multi-day' => [
            ['category' => 'shelter', 'name' => 'Backpacking Tent', 'weight' => 1200],
            ['category' => 'sleep_system', 'name' => 'Sleeping Bag', 'weight' => 900],
            ['category' => 'sleep_system', 'name' => 'Sleeping Pad', 'weight' => 450],
            ['category' => 'backpack', 'name' => 'Multi-day Pack', 'weight' => 2000],
            ['category' => 'cooking', 'name' => 'Cooking System', 'weight' => 300],
            ['category' => 'water', 'name' => 'Water Treatment', 'weight' => 150],
            ['category' => 'clothing', 'name' => 'Layer System', 'weight' => 800],
            ['category' => 'hygiene', 'name' => 'Toiletries', 'weight' => 200],
            ['category' => 'electronics', 'name' => 'Power Bank', 'weight' => 200],
        ],
        'ultralight' => [
            ['category' => 'shelter', 'name' => 'Ultralight Tent', 'weight' => 800],
            ['category' => 'sleep_system', 'name' => 'Quilt', 'weight' => 600],
            ['category' => 'sleep_system', 'name' => 'Ultralight Pad', 'weight' => 350],
            ['category' => 'backpack', 'name' => 'Ultralight Pack', 'weight' => 900],
            ['category' => 'cooking', 'name' => 'Canister Stove', 'weight' => 70],
            ['category' => 'water', 'name' => 'Water Treatment', 'weight' => 80],
            ['category' => 'electronics', 'name' => 'Power Bank', 'weight' => 200],
            ['category' => 'hygiene', 'name' => 'Minimal Toiletries', 'weight' => 50],
        ],
        'winter' => [
            ['category' => 'shelter', 'name' => '4-Season Tent', 'weight' => 2000],
            ['category' => 'sleep_system', 'name' => 'Winter Sleeping Bag', 'weight' => 1200],
            ['category' => 'sleep_system', 'name' => 'Insulated Pad', 'weight' => 600],
            ['category' => 'clothing', 'name' => 'Winter Layer System', 'weight' => 1500],
            ['category' => 'safety', 'name' => 'Avalanche Safety Gear', 'weight' => 800],
            ['category' => 'cooking', 'name' => 'Cold Weather Stove', 'weight' => 200],
            ['category' => 'tools', 'name' => 'Snow Tools', 'weight' => 500],
        ]
    ];
    
    return $templates[$type] ?? [];
}

/**
 * Get estimated stats for template
 */
function getTemplateEstimatedStats($type) {
    $items = getTemplateItemsByType($type);
    
    $totalWeight = 0;
    $itemCount = 0;
    
    foreach ($items as $item) {
        $totalWeight += ($item['weight'] ?? 0) * ($item['quantity'] ?? 1);
        $itemCount++;
    }
    
    return [
        'estimated_weight' => $totalWeight,
        'item_count' => $itemCount
    ];
}

/**
 * Generate packing suggestions
 */
function generatePackingSuggestions($backpackType, $userGear, $currentItems) {
    $suggestions = [];
    $currentCategories = array_column($currentItems, 'category');
    $essentialCategories = getEssentialCategoriesForType($backpackType);
    
    // Find missing essential categories
    $missingCategories = array_diff($essentialCategories, $currentCategories);
    
    foreach ($missingCategories as $category) {
        // Find user gear in this category
        $categoryGear = array_filter($userGear, function($gear) use ($category) {
            return $gear['category'] === $category;
        });
        
        if (!empty($categoryGear)) {
            $suggestions[] = [
                'type' => 'missing_category',
                'category' => $category,
                'message' => "Consider adding {$category} items",
                'gear_options' => array_values($categoryGear)
            ];
        } else {
            $suggestions[] = [
                'type' => 'missing_category',
                'category' => $category,
                'message' => "You might want to add {$category} items to your gear box first",
                'gear_options' => []
            ];
        }
    }
    
    return $suggestions;
}

/**
 * Get essential categories for backpack type
 */
function getEssentialCategoriesForType($type) {
    $essentials = [
        'day-hike' => ['navigation', 'safety', 'water', 'food', 'clothing'],
        'weekend' => ['shelter', 'sleep_system', 'cooking', 'water', 'food', 'clothing', 'safety', 'navigation'],
        'multi-day' => ['shelter', 'sleep_system', 'cooking', 'water', 'food', 'clothing', 'safety', 'navigation', 'hygiene'],
        'ultralight' => ['shelter', 'sleep_system', 'cooking', 'water', 'food', 'clothing', 'safety'],
        'winter' => ['shelter', 'sleep_system', 'cooking', 'water', 'food', 'clothing', 'safety', 'tools'],
        'custom' => ['safety', 'water', 'food']
    ];
    
    return $essentials[$type] ?? $essentials['custom'];
}

/**
 * Update backpack sections
 */
function updateBackpackSections($db, $backpackId, $sections) {
    foreach ($sections as $section) {
        if (isset($section['id'])) {
            // Update existing section
            $updates = [];
            if (isset($section['name'])) $updates['name'] = $section['name'];
            if (isset($section['capacity_percentage'])) $updates['capacity_percentage'] = $section['capacity_percentage'];
            if (isset($section['max_weight'])) $updates['max_weight'] = $section['max_weight'];
            if (isset($section['color'])) $updates['color'] = $section['color'];
            if (isset($section['sort_order'])) $updates['sort_order'] = $section['sort_order'];
            
            if (!empty($updates)) {
                $db->update('backpack_sections', $updates, 'id = :id AND backpack_id = :backpack_id', [
                    'id' => $section['id'],
                    'backpack_id' => $backpackId
                ]);
            }
        }
    }
}

/**
 * Update backpack items
 */
function updateBackpackItems($db, $backpackId, $items) {
    // For simplicity, we'll replace all items
    // In a production system, you might want to do a more sophisticated diff
    
    // Delete existing items
    $db->delete('backpack_items', 'backpack_id = :backpack_id', ['backpack_id' => $backpackId]);
    
    // Add new items
    foreach ($items as $item) {
        addItemToBackpack($db, $backpackId, $item);
    }
}