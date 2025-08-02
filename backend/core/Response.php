<?php
/**
 * Response Handler Class
 * 
 * Standardizes API responses
 */

namespace BeyondTrailTales\Core;

class Response {
    /**
     * Send success response
     */
    public static function success($data = null, $message = 'Success', $meta = null) {
        $response = [
            'success' => true,
            'message' => $message
        ];
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        if ($meta !== null) {
            $response['meta'] = $meta;
        }
        
        self::send($response);
    }
    
    /**
     * Send error response
     */
    public static function error($message = 'Error', $code = null, $details = null, $statusCode = 400) {
        $response = [
            'success' => false,
            'error' => [
                'message' => $message
            ]
        ];
        
        if ($code !== null) {
            $response['error']['code'] = $code;
        }
        
        if ($details !== null) {
            $response['error']['details'] = $details;
        }
        
        self::send($response, $statusCode);
    }
    
    /**
     * Send validation error response
     */
    public static function validationError($errors) {
        self::error(
            'Validation failed',
            'VALIDATION_ERROR',
            $errors,
            422
        );
    }
    
    /**
     * Send unauthorized response
     */
    public static function unauthorized($message = 'Unauthorized') {
        self::error($message, 'UNAUTHORIZED', null, 401);
    }
    
    /**
     * Send forbidden response
     */
    public static function forbidden($message = 'Forbidden') {
        self::error($message, 'FORBIDDEN', null, 403);
    }
    
    /**
     * Send not found response
     */
    public static function notFound($message = 'Resource not found') {
        self::error($message, 'NOT_FOUND', null, 404);
    }
    
    /**
     * Send method not allowed response
     */
    public static function methodNotAllowed($allowed = []) {
        header('Allow: ' . implode(', ', $allowed));
        self::error('Method not allowed', 'METHOD_NOT_ALLOWED', null, 405);
    }
    
    /**
     * Send too many requests response
     */
    public static function tooManyRequests($message = 'Too many requests', $retryAfter = null) {
        if ($retryAfter) {
            header('Retry-After: ' . $retryAfter);
        }
        self::error($message, 'RATE_LIMIT_EXCEEDED', null, 429);
    }
    
    /**
     * Send server error response
     */
    public static function serverError($message = 'Internal server error') {
        self::error($message, 'SERVER_ERROR', null, 500);
    }
    
    /**
     * Send paginated response
     */
    public static function paginated($data, $page, $perPage, $total) {
        $totalPages = ceil($total / $perPage);
        
        $meta = [
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
                'has_next' => $page < $totalPages,
                'has_prev' => $page > 1
            ]
        ];
        
        self::success($data, 'Success', $meta);
    }
    
    /**
     * Send file download response
     */
    public static function file($filePath, $filename = null, $contentType = null) {
        if (!file_exists($filePath)) {
            self::notFound('File not found');
            return;
        }
        
        if (!$filename) {
            $filename = basename($filePath);
        }
        
        if (!$contentType) {
            $contentType = mime_content_type($filePath);
        }
        
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache, must-revalidate');
        
        readfile($filePath);
        exit;
    }
    
    /**
     * Send no content response
     */
    public static function noContent() {
        http_response_code(204);
        exit;
    }
    
    /**
     * Send created response
     */
    public static function created($data = null, $location = null) {
        if ($location) {
            header('Location: ' . $location);
        }
        
        http_response_code(201);
        
        if ($data !== null) {
            self::success($data, 'Created');
        } else {
            exit;
        }
    }
    
    /**
     * Send raw response
     */
    public static function raw($data, $contentType = 'text/plain', $statusCode = 200) {
        header('Content-Type: ' . $contentType);
        http_response_code($statusCode);
        echo $data;
        exit;
    }
    
    /**
     * Send JSON response
     */
    private static function send($data, $statusCode = 200) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($statusCode);
        
        // Add request ID for debugging
        if (defined('REQUEST_ID')) {
            $data['request_id'] = REQUEST_ID;
        }
        
        // Add timestamp
        $data['timestamp'] = date('c');
        
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
}