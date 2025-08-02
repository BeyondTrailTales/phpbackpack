<?php
/**
 * Authentication Handler Class
 * 
 * Handles JWT token generation and validation
 */

namespace BeyondTrailTales\Core;

use \Firebase\JWT\JWT;
use \Firebase\JWT\Key;
use \Firebase\JWT\ExpiredException;
use \Firebase\JWT\SignatureInvalidException;
use \Firebase\JWT\BeforeValidException;

class Auth {
    private static $instance = null;
    private $userId = null;
    private $user = null;
    
    /**
     * Get Auth instance (singleton)
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Generate access token
     */
    public function generateAccessToken($userId, $email) {
        $payload = [
            'iss' => JWT_ISSUER,
            'aud' => JWT_ISSUER,
            'iat' => time(),
            'nbf' => time(),
            'exp' => time() + JWT_ACCESS_TOKEN_EXPIRY,
            'sub' => $userId,
            'email' => $email,
            'type' => 'access'
        ];
        
        return JWT::encode($payload, JWT_SECRET, JWT_ALGORITHM);
    }
    
    /**
     * Generate refresh token
     */
    public function generateRefreshToken($userId) {
        $payload = [
            'iss' => JWT_ISSUER,
            'aud' => JWT_ISSUER,
            'iat' => time(),
            'nbf' => time(),
            'exp' => time() + JWT_REFRESH_TOKEN_EXPIRY,
            'sub' => $userId,
            'type' => 'refresh'
        ];
        
        return JWT::encode($payload, JWT_SECRET, JWT_ALGORITHM);
    }
    
    /**
     * Generate both tokens
     */
    public function generateTokens($userId, $email) {
        return [
            'access_token' => $this->generateAccessToken($userId, $email),
            'refresh_token' => $this->generateRefreshToken($userId),
            'token_type' => 'Bearer',
            'expires_in' => JWT_ACCESS_TOKEN_EXPIRY
        ];
    }
    
    /**
     * Validate token
     */
    public function validateToken($token, $type = 'access') {
        try {
            $decoded = JWT::decode($token, new Key(JWT_SECRET, JWT_ALGORITHM));
            
            // Check token type
            if ($decoded->type !== $type) {
                return [
                    'valid' => false,
                    'error' => 'Invalid token type'
                ];
            }
            
            // Check issuer and audience
            if ($decoded->iss !== JWT_ISSUER || $decoded->aud !== JWT_ISSUER) {
                return [
                    'valid' => false,
                    'error' => 'Invalid token issuer'
                ];
            }
            
            return [
                'valid' => true,
                'payload' => $decoded
            ];
            
        } catch (ExpiredException $e) {
            return [
                'valid' => false,
                'error' => 'Token has expired'
            ];
        } catch (SignatureInvalidException $e) {
            return [
                'valid' => false,
                'error' => 'Invalid token signature'
            ];
        } catch (BeforeValidException $e) {
            return [
                'valid' => false,
                'error' => 'Token not yet valid'
            ];
        } catch (\Exception $e) {
            return [
                'valid' => false,
                'error' => 'Invalid token'
            ];
        }
    }
    
    /**
     * Authenticate request
     */
    public function authenticate(Request $request) {
        $token = $request->getBearerToken();
        
        if (!$token) {
            return false;
        }
        
        $result = $this->validateToken($token);
        
        if (!$result['valid']) {
            return false;
        }
        
        $this->userId = $result['payload']->sub;
        return true;
    }
    
    /**
     * Get authenticated user ID
     */
    public function getUserId() {
        return $this->userId;
    }
    
    /**
     * Set authenticated user ID (for testing)
     */
    public function setUserId($userId) {
        $this->userId = $userId;
    }
    
    /**
     * Get authenticated user
     */
    public function getUser() {
        if ($this->user === null && $this->userId !== null) {
            $db = Database::getInstance();
            $this->user = $db->select('users', 'id = :id', ['id' => $this->userId], ['single' => true]);
        }
        
        return $this->user;
    }
    
    /**
     * Check if user is authenticated
     */
    public function check() {
        return $this->userId !== null;
    }
    
    /**
     * Check if user is guest (not authenticated)
     */
    public function guest() {
        return $this->userId === null;
    }
    
    /**
     * Logout (clear auth state)
     */
    public function logout() {
        $this->userId = null;
        $this->user = null;
    }
    
    /**
     * Hash password
     */
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
    
    /**
     * Verify password
     */
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Generate random token
     */
    public function generateRandomToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    /**
     * Rate limit check
     */
    public function checkRateLimit($identifier, $maxAttempts = LOGIN_ATTEMPTS_LIMIT, $window = LOGIN_ATTEMPTS_WINDOW) {
        $db = Database::getInstance();
        
        // Clean old attempts
        $db->delete('login_attempts', 'created_at < DATE_SUB(NOW(), INTERVAL :window SECOND)', ['window' => $window]);
        
        // Count recent attempts
        $attempts = $db->count('login_attempts', 'identifier = :identifier AND created_at > DATE_SUB(NOW(), INTERVAL :window SECOND)', [
            'identifier' => $identifier,
            'window' => $window
        ]);
        
        return $attempts < $maxAttempts;
    }
    
    /**
     * Record login attempt
     */
    public function recordLoginAttempt($identifier, $success = false) {
        $db = Database::getInstance();
        
        if ($success) {
            // Clear attempts on successful login
            $db->delete('login_attempts', 'identifier = :identifier', ['identifier' => $identifier]);
        } else {
            // Record failed attempt
            $db->insert('login_attempts', [
                'identifier' => $identifier,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }
    }
}