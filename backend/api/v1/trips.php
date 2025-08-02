<?php
/**
 * Trips Management Endpoints
 * 
 * Handles trip CRUD operations with backpack integration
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

// Authenticate all trip endpoints
if (!$auth->authenticate($request)) {
    Response::unauthorized();
}

$userId = $auth->getUserId();

switch ($method) {
    case 'GET':
        if ($action) {
            handleGetTrip($db, $userId, $action);
        } else {
            handleGetTrips($db, $userId, $request);
        }
        break;
        
    case 'POST':
        handleCreateTrip($db, $userId, $request);
        break;
        
    case 'PUT':
        if (!$action) {
            Response::error('Trip ID is required', 'MISSING_ID');
        }
        if ($subAction === 'backpack') {
            handleUpdateTripBackpack($db, $userId, $action, $request);
        } else {
            handleUpdateTrip($db, $userId, $action, $request);
        }
        break;
        
    case 'DELETE':
        if (!$action) {
            Response::error('Trip ID is required', 'MISSING_ID');
        }
        handleDeleteTrip($db, $userId, $action);
        break;
        
    default:
        Response::methodNotAllowed(['GET', 'POST', 'PUT', 'DELETE']);
}

/**
 * Get all trips for user
 */
function handleGetTrips($db, $userId, $request) {
    $type = $request->getQuery('type');
    $includeBackpack = $request->getQuery('include_backpack') === 'true';
    $status = $request->getQuery('status'); // upcoming, completed, all
    
    $conditions = ['user_id = :user_id'];
    $params = ['user_id' => $userId];
    
    if ($type) {
        $conditions[] = 'trip_type = :type';
        $params['type'] = $type;
    }
    
    if ($status === 'upcoming') {
        $conditions[] = 'is_completed = FALSE';
    } elseif ($status === 'completed') {
        $conditions[] = 'is_completed = TRUE';
    }
    
    $where = implode(' AND ', $conditions);
    
    $query = "
        SELECT 
            t.*,
            " . ($includeBackpack ? "
            bc.name as backpack_name,
            bc.type as backpack_type,
            bc.total_weight as backpack_weight,
            bc.total_items as backpack_items
            " : "NULL as backpack_name") . "
        FROM trips t
        " . ($includeBackpack ? "LEFT JOIN backpack_configurations bc ON t.backpack_id = bc.id" : "") . "
        WHERE {$where}
        ORDER BY 
            CASE WHEN t.start_date >= CURDATE() THEN t.start_date END ASC,
            CASE WHEN t.start_date < CURDATE() THEN t.start_date END DESC,
            t.created_at DESC
    ";
    
    $trips = $db->query($query, $params)->fetchAll();
    
    // Add computed fields
    foreach ($trips as &$trip) {
        $trip['status'] = getTripStatus($trip);
        $trip['days_until'] = getDaysUntil($trip['start_date']);
        
        if ($includeBackpack && $trip['backpack_id']) {
            $trip['backpack_summary'] = [
                'id' => $trip['backpack_id'],
                'name' => $trip['backpack_name'],
                'type' => $trip['backpack_type'],
                'total_weight' => $trip['backpack_weight'],
                'total_items' => $trip['backpack_items']
            ];
        }
    }
    
    Response::success($trips);
}

/**
 * Get specific trip with details
 */
function handleGetTrip($db, $userId, $tripId) {
    $query = "
        SELECT 
            t.*,
            bc.name as backpack_name,
            bc.type as backpack_type,
            bc.total_weight as backpack_weight,
            bc.total_items as backpack_items
        FROM trips t
        LEFT JOIN backpack_configurations bc ON t.backpack_id = bc.id
        WHERE t.id = :id AND t.user_id = :user_id
    ";
    
    $trip = $db->query($query, [
        'id' => $tripId,
        'user_id' => $userId
    ])->fetch();
    
    if (!$trip) {
        Response::notFound('Trip not found');
    }
    
    // Add computed fields
    $trip['status'] = getTripStatus($trip);
    $trip['days_until'] = getDaysUntil($trip['start_date']);
    
    // Add backpack details if assigned
    if ($trip['backpack_id']) {
        $trip['backpack'] = [
            'id' => $trip['backpack_id'],
            'name' => $trip['backpack_name'],
            'type' => $trip['backpack_type'],
            'total_weight' => $trip['backpack_weight'],
            'total_items' => $trip['backpack_items']
        ];
        
        // Clean up the individual fields
        unset($trip['backpack_name'], $trip['backpack_type'], $trip['backpack_weight'], $trip['backpack_items']);
    }
    
    Response::success($trip);
}

/**
 * Create new trip
 */
function handleCreateTrip($db, $userId, $request) {
    $data = $request->getBody();
    
    // Validate required fields
    $validator = new Validator($data);
    $validator->required('name', 'Trip name is required')
             ->string('name', 'Trip name must be a string')
             ->maxLength('name', 255, 'Trip name must be less than 255 characters')
             ->in('trip_type', ['day_hike', 'weekend', 'thru_hike', 'car_camping', 'backpacking', 'other'], 'Invalid trip type');
    
    if (isset($data['start_date'])) {
        $validator->date('start_date', 'Invalid start date format');
    }
    
    if (isset($data['end_date'])) {
        $validator->date('end_date', 'Invalid end date format');
    }
    
    if (isset($data['backpack_id'])) {
        $validator->integer('backpack_id', 'Invalid backpack ID');
    }
    
    if (!$validator->isValid()) {
        Response::error('Validation failed', 'VALIDATION_ERROR', $validator->getErrors());
    }
    
    // Validate backpack ownership if provided
    if (!empty($data['backpack_id'])) {
        $backpack = $db->select('backpack_configurations', 
            'id = :id AND user_id = :user_id', 
            ['id' => $data['backpack_id'], 'user_id' => $userId], 
            ['single' => true]
        );
        
        if (!$backpack) {
            Response::error('Backpack configuration not found or access denied', 'BACKPACK_NOT_FOUND');
        }
    }
    
    try {
        $db->beginTransaction();
        
        // Calculate duration if dates are provided
        $duration = null;
        if (!empty($data['start_date']) && !empty($data['end_date'])) {
            $start = new DateTime($data['start_date']);
            $end = new DateTime($data['end_date']);
            $duration = $end->diff($start)->days + 1; // Include both start and end days
        }
        
        // Create trip
        $tripId = $db->insert('trips', [
            'user_id' => $userId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'duration' => $duration,
            'trip_type' => $data['trip_type'] ?? 'backpacking',
            'difficulty' => $data['difficulty'] ?? 'moderate',
            'distance' => $data['distance'] ?? null,
            'elevation_gain' => $data['elevation_gain'] ?? null,
            'location' => $data['location'] ?? null,
            'trail_name' => $data['trail_name'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'weather_conditions' => $data['weather_conditions'] ?? null,
            'temperature_range' => $data['temperature_range'] ?? null,
            'notes' => $data['notes'] ?? null,
            'is_public' => $data['is_public'] ?? false,
            'backpack_id' => $data['backpack_id'] ?? null
        ]);
        
        // Update backpack last_used if assigned
        if (!empty($data['backpack_id'])) {
            $db->update('backpack_configurations', 
                ['last_used' => date('Y-m-d H:i:s')], 
                'id = :id', 
                ['id' => $data['backpack_id']]
            );
        }
        
        $db->commit();
        
        // Fetch created trip
        $trip = $db->select('trips', 'id = :id', ['id' => $tripId], ['single' => true]);
        $trip['status'] = getTripStatus($trip);
        $trip['days_until'] = getDaysUntil($trip['start_date']);
        
        Response::created($trip, 'Trip created successfully');
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Failed to create trip: ' . $e->getMessage());
    }
}

/**
 * Update trip
 */
function handleUpdateTrip($db, $userId, $tripId, $request) {
    // Check ownership
    $trip = $db->select('trips', 
        'id = :id AND user_id = :user_id', 
        ['id' => $tripId, 'user_id' => $userId], 
        ['single' => true]
    );
    
    if (!$trip) {
        Response::notFound('Trip not found');
    }
    
    $data = $request->getBody();
    
    // Validate backpack ownership if being updated
    if (!empty($data['backpack_id'])) {
        $backpack = $db->select('backpack_configurations', 
            'id = :id AND user_id = :user_id', 
            ['id' => $data['backpack_id'], 'user_id' => $userId], 
            ['single' => true]
        );
        
        if (!$backpack) {
            Response::error('Backpack configuration not found or access denied', 'BACKPACK_NOT_FOUND');
        }
    }
    
    try {
        $db->beginTransaction();
        
        // Build update array
        $updates = [];
        $allowedFields = [
            'name', 'description', 'start_date', 'end_date', 'trip_type', 'difficulty',
            'distance', 'elevation_gain', 'location', 'trail_name', 'latitude', 
            'longitude', 'weather_conditions', 'temperature_range', 'notes', 
            'is_public', 'is_completed', 'backpack_id'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updates[$field] = $data[$field];
            }
        }
        
        // Recalculate duration if dates are being updated
        if (isset($data['start_date']) || isset($data['end_date'])) {
            $startDate = $data['start_date'] ?? $trip['start_date'];
            $endDate = $data['end_date'] ?? $trip['end_date'];
            
            if ($startDate && $endDate) {
                $start = new DateTime($startDate);
                $end = new DateTime($endDate);
                $updates['duration'] = $end->diff($start)->days + 1;
            }
        }
        
        // Set completion timestamp if marking as completed
        if (isset($data['is_completed']) && $data['is_completed'] && !$trip['is_completed']) {
            $updates['completed_at'] = date('Y-m-d H:i:s');
        }
        
        if (!empty($updates)) {
            $db->update('trips', $updates, 'id = :id', ['id' => $tripId]);
        }
        
        // Update backpack last_used if assigned
        if (!empty($data['backpack_id'])) {
            $db->update('backpack_configurations', 
                ['last_used' => date('Y-m-d H:i:s')], 
                'id = :id', 
                ['id' => $data['backpack_id']]
            );
        }
        
        $db->commit();
        
        // Fetch updated trip
        $trip = $db->select('trips', 'id = :id', ['id' => $tripId], ['single' => true]);
        $trip['status'] = getTripStatus($trip);
        $trip['days_until'] = getDaysUntil($trip['start_date']);
        
        Response::success($trip, 'Trip updated successfully');
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Failed to update trip: ' . $e->getMessage());
    }
}

/**
 * Update trip's backpack assignment
 */
function handleUpdateTripBackpack($db, $userId, $tripId, $request) {
    // Check trip ownership
    $trip = $db->select('trips', 
        'id = :id AND user_id = :user_id', 
        ['id' => $tripId, 'user_id' => $userId], 
        ['single' => true]
    );
    
    if (!$trip) {
        Response::notFound('Trip not found');
    }
    
    $data = $request->getBody();
    $backpackId = $data['backpack_id'] ?? null;
    
    // Validate backpack ownership if provided
    if ($backpackId) {
        $backpack = $db->select('backpack_configurations', 
            'id = :id AND user_id = :user_id', 
            ['id' => $backpackId, 'user_id' => $userId], 
            ['single' => true]
        );
        
        if (!$backpack) {
            Response::error('Backpack configuration not found or access denied', 'BACKPACK_NOT_FOUND');
        }
    }
    
    try {
        $db->beginTransaction();
        
        // Update trip's backpack assignment
        $db->update('trips', 
            ['backpack_id' => $backpackId], 
            'id = :id', 
            ['id' => $tripId]
        );
        
        // Update backpack last_used if assigned
        if ($backpackId) {
            $db->update('backpack_configurations', 
                ['last_used' => date('Y-m-d H:i:s')], 
                'id = :id', 
                ['id' => $backpackId]
            );
        }
        
        $db->commit();
        
        // Fetch updated trip with backpack info
        $query = "
            SELECT 
                t.*,
                bc.name as backpack_name,
                bc.type as backpack_type,
                bc.total_weight as backpack_weight,
                bc.total_items as backpack_items
            FROM trips t
            LEFT JOIN backpack_configurations bc ON t.backpack_id = bc.id
            WHERE t.id = :id
        ";
        
        $trip = $db->query($query, ['id' => $tripId])->fetch();
        $trip['status'] = getTripStatus($trip);
        $trip['days_until'] = getDaysUntil($trip['start_date']);
        
        if ($trip['backpack_id']) {
            $trip['backpack'] = [
                'id' => $trip['backpack_id'],
                'name' => $trip['backpack_name'],
                'type' => $trip['backpack_type'],
                'total_weight' => $trip['backpack_weight'],
                'total_items' => $trip['backpack_items']
            ];
            unset($trip['backpack_name'], $trip['backpack_type'], $trip['backpack_weight'], $trip['backpack_items']);
        }
        
        Response::success($trip, 'Trip backpack updated successfully');
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Failed to update trip backpack: ' . $e->getMessage());
    }
}

/**
 * Delete trip
 */
function handleDeleteTrip($db, $userId, $tripId) {
    // Check ownership
    $trip = $db->select('trips', 
        'id = :id AND user_id = :user_id', 
        ['id' => $tripId, 'user_id' => $userId], 
        ['single' => true]
    );
    
    if (!$trip) {
        Response::notFound('Trip not found');
    }
    
    try {
        $db->beginTransaction();
        
        // Delete associated data (photos, itineraries, etc.)
        // Note: packing_list_items will be handled by foreign key constraints
        $db->delete('photos', 'trip_id = :trip_id', ['trip_id' => $tripId]);
        $db->delete('itineraries', 'trip_id = :trip_id', ['trip_id' => $tripId]);
        
        // Delete the trip
        $db->delete('trips', 'id = :id', ['id' => $tripId]);
        
        $db->commit();
        
        Response::success(null, 'Trip deleted successfully');
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Failed to delete trip: ' . $e->getMessage());
    }
}

// Helper Functions

/**
 * Get trip status based on dates and completion
 */
function getTripStatus($trip) {
    if ($trip['is_completed']) {
        return 'completed';
    }
    
    if (empty($trip['start_date'])) {
        return 'planning';
    }
    
    $today = new DateTime();
    $startDate = new DateTime($trip['start_date']);
    $endDate = $trip['end_date'] ? new DateTime($trip['end_date']) : $startDate;
    
    if ($today < $startDate) {
        return 'upcoming';
    } elseif ($today >= $startDate && $today <= $endDate) {
        return 'active';
    } else {
        return 'overdue';
    }
}

/**
 * Get days until trip start
 */
function getDaysUntil($startDate) {
    if (empty($startDate)) {
        return null;
    }
    
    $today = new DateTime();
    $start = new DateTime($startDate);
    $diff = $today->diff($start);
    
    if ($start < $today) {
        return -$diff->days; // Negative for past dates
    }
    
    return $diff->days;
}