<?php
/**
 * Request Handler Class
 * 
 * Handles incoming HTTP requests
 */

namespace BeyondTrailTales\Core;

class Request {
    private $method;
    private $uri;
    private $headers;
    private $body;
    private $query;
    private $params = [];
    
    public function __construct() {
        $this->method = $_SERVER['REQUEST_METHOD'];
        $this->uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $this->headers = $this->getHeaders();
        $this->query = $_GET;
        $this->body = $this->parseBody();
    }
    
    /**
     * Get request method
     */
    public function getMethod() {
        return $this->method;
    }
    
    /**
     * Get request URI
     */
    public function getUri() {
        return $this->uri;
    }
    
    /**
     * Get all headers
     */
    public function getHeaders() {
        if ($this->headers === null) {
            $headers = [];
            
            if (function_exists('getallheaders')) {
                $headers = getallheaders();
            } else {
                // Fallback for nginx
                foreach ($_SERVER as $name => $value) {
                    if (substr($name, 0, 5) == 'HTTP_') {
                        $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
                        $headers[$name] = $value;
                    }
                }
            }
            
            $this->headers = array_change_key_case($headers, CASE_LOWER);
        }
        
        return $this->headers;
    }
    
    /**
     * Get specific header
     */
    public function getHeader($name) {
        $name = strtolower($name);
        return $this->headers[$name] ?? null;
    }
    
    /**
     * Get authorization header
     */
    public function getAuthorizationHeader() {
        $auth = $this->getHeader('authorization');
        
        if (!$auth && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $auth = $_SERVER['HTTP_AUTHORIZATION'];
        }
        
        // Apache workaround
        if (!$auth && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            $auth = $headers['Authorization'] ?? null;
        }
        
        return $auth;
    }
    
    /**
     * Get bearer token
     */
    public function getBearerToken() {
        $auth = $this->getAuthorizationHeader();
        
        if ($auth && preg_match('/Bearer\s+(.+)/', $auth, $matches)) {
            return $matches[1];
        }
        
        return null;
    }
    
    /**
     * Parse request body
     */
    private function parseBody() {
        if (in_array($this->method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            $contentType = $this->getHeader('content-type') ?? '';
            
            if (strpos($contentType, 'application/json') !== false) {
                $raw = file_get_contents('php://input');
                $decoded = json_decode($raw, true);
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    return [];
                }
                
                return $decoded ?: [];
            } elseif (strpos($contentType, 'application/x-www-form-urlencoded') !== false) {
                return $_POST;
            } elseif (strpos($contentType, 'multipart/form-data') !== false) {
                return $_POST;
            } else {
                // Raw body
                return file_get_contents('php://input');
            }
        }
        
        return [];
    }
    
    /**
     * Get body data
     */
    public function getBody($key = null, $default = null) {
        if ($key === null) {
            return $this->body;
        }
        
        return $this->body[$key] ?? $default;
    }
    
    /**
     * Get query parameter
     */
    public function getQuery($key = null, $default = null) {
        if ($key === null) {
            return $this->query;
        }
        
        return $this->query[$key] ?? $default;
    }
    
    /**
     * Get route parameter
     */
    public function getParam($key, $default = null) {
        return $this->params[$key] ?? $default;
    }
    
    /**
     * Set route parameters
     */
    public function setParams($params) {
        $this->params = $params;
    }
    
    /**
     * Get all input (body + query)
     */
    public function all() {
        return array_merge($this->query, (array)$this->body);
    }
    
    /**
     * Get specific input
     */
    public function input($key, $default = null) {
        $all = $this->all();
        return $all[$key] ?? $default;
    }
    
    /**
     * Check if input exists
     */
    public function has($key) {
        return array_key_exists($key, $this->all());
    }
    
    /**
     * Get only specified keys
     */
    public function only($keys) {
        $all = $this->all();
        return array_intersect_key($all, array_flip($keys));
    }
    
    /**
     * Get all except specified keys
     */
    public function except($keys) {
        $all = $this->all();
        return array_diff_key($all, array_flip($keys));
    }
    
    /**
     * Check if request is JSON
     */
    public function isJson() {
        $contentType = $this->getHeader('content-type') ?? '';
        return strpos($contentType, 'application/json') !== false;
    }
    
    /**
     * Check if request is AJAX
     */
    public function isAjax() {
        return $this->getHeader('x-requested-with') === 'XMLHttpRequest';
    }
    
    /**
     * Check if request is secure (HTTPS)
     */
    public function isSecure() {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') 
            || $_SERVER['SERVER_PORT'] == 443
            || ($this->getHeader('x-forwarded-proto') === 'https');
    }
    
    /**
     * Get client IP address
     */
    public function getClientIp() {
        $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    
                    if (filter_var($ip, FILTER_VALIDATE_IP, 
                        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    /**
     * Get user agent
     */
    public function getUserAgent() {
        return $this->getHeader('user-agent') ?? '';
    }
    
    /**
     * Get uploaded files
     */
    public function getFiles() {
        return $_FILES;
    }
    
    /**
     * Get specific uploaded file
     */
    public function getFile($key) {
        return $_FILES[$key] ?? null;
    }
    
    /**
     * Check if file was uploaded
     */
    public function hasFile($key) {
        return isset($_FILES[$key]) && $_FILES[$key]['error'] !== UPLOAD_ERR_NO_FILE;
    }
}