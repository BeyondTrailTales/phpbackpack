<?php
/**
 * Authentication Configuration
 * 
 * JWT and authentication settings
 */

// Prevent direct access
if (!defined('API_ACCESS')) {
    http_response_code(403);
    die('Direct access not permitted');
}

// JWT Configuration
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'your-secret-key-change-this-in-production');
define('JWT_ACCESS_TOKEN_EXPIRY', 3600); // 1 hour
define('JWT_REFRESH_TOKEN_EXPIRY', 2592000); // 30 days
define('JWT_ALGORITHM', 'HS256');
define('JWT_ISSUER', 'beyondtrailtales-api');

// Password requirements
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_REQUIRE_UPPERCASE', true);
define('PASSWORD_REQUIRE_LOWERCASE', true);
define('PASSWORD_REQUIRE_NUMBER', true);
define('PASSWORD_REQUIRE_SPECIAL', false);

// Rate limiting
define('LOGIN_ATTEMPTS_LIMIT', getenv('APP_ENV') === 'development' ? 999 : 5);
define('LOGIN_ATTEMPTS_WINDOW', 900); // 15 minutes
define('LOCKOUT_DURATION', getenv('APP_ENV') === 'development' ? 60 : 1800); // 1 minute in dev, 30 minutes in prod

// Session configuration
define('SESSION_LIFETIME', 86400); // 24 hours
define('SESSION_SECURE', getenv('APP_ENV') === 'production');
define('SESSION_HTTPONLY', true);
define('SESSION_SAMESITE', 'Lax');

// API Keys (for future use)
define('API_KEY_LENGTH', 32);
define('API_KEY_PREFIX', 'btc_');

/**
 * Generate a secure random token
 */
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Hash password using bcrypt
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Validate password strength
 */
function validatePasswordStrength($password) {
    $errors = [];
    
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = "Password must be at least " . PASSWORD_MIN_LENGTH . " characters long";
    }
    
    if (PASSWORD_REQUIRE_UPPERCASE && !preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    
    if (PASSWORD_REQUIRE_LOWERCASE && !preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    
    if (PASSWORD_REQUIRE_NUMBER && !preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }
    
    if (PASSWORD_REQUIRE_SPECIAL && !preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Password must contain at least one special character";
    }
    
    return [
        'valid' => empty($errors),
        'errors' => $errors
    ];
}