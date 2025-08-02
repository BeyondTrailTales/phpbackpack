<?php
/**
 * Weather API Endpoints
 * 
 * Provides weather forecast data for trip planning
 */

// Prevent direct access
if (!defined('API_ACCESS')) {
    http_response_code(403);
    die('Direct access not permitted');
}

use BeyondTrailTales\Core\Response;

$method = $request->getMethod();
$action = $request->getParam('id');

switch ($action) {
    case 'forecast':
        if ($method !== 'GET') {
            Response::methodNotAllowed(['GET']);
        }
        handleForecast($request);
        break;
        
    default:
        Response::notFound('Weather endpoint not found');
}

/**
 * Handle weather forecast request
 */
function handleForecast($request) {
    $location = $request->getQuery('location');
    $startDate = $request->getQuery('startDate');
    $endDate = $request->getQuery('endDate');
    
    // Validate input
    if (!$location) {
        Response::error('Location is required', 'MISSING_LOCATION');
    }
    
    if (!$startDate) {
        Response::error('Start date is required', 'MISSING_START_DATE');
    }
    
    // For now, return mock weather data
    // TODO: Integrate with real weather API
    $forecast = [];
    
    if ($startDate) {
        $start = new DateTime($startDate);
        $end = $endDate ? new DateTime($endDate) : clone $start;
        
        $current = clone $start;
        while ($current <= $end) {
            $forecast[] = [
                'date' => $current->format('Y-m-d'),
                'high' => rand(60, 85),
                'low' => rand(40, 60),
                'conditions' => ['Sunny', 'Partly Cloudy', 'Cloudy', 'Light Rain'][rand(0, 3)],
                'precipitation' => rand(0, 30),
                'humidity' => rand(30, 80),
                'wind' => rand(5, 20),
                'icon' => 'sunny' // TODO: Map to actual weather conditions
            ];
            
            $current->add(new DateInterval('P1D'));
        }
    }
    
    Response::success([
        'location' => $location,
        'forecast' => $forecast,
        'units' => [
            'temperature' => 'fahrenheit',
            'precipitation' => 'percent',
            'wind' => 'mph'
        ]
    ], 'Weather forecast retrieved');
}