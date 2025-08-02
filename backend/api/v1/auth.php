<?php
/**
 * Authentication Endpoints
 * 
 * Handles user registration, login, logout, and token management
 */

// Prevent direct access
if (!defined('API_ACCESS')) {
    http_response_code(403);
    die('Direct access not permitted');
}


use BeyondTrailTales\Core\Database;
use BeyondTrailTales\Core\Response;
use BeyondTrailTales\Core\Auth;
use BeyondTrailTales\Utils\Validator;

$db = Database::getInstance();
$auth = Auth::getInstance();
$method = $request->getMethod();

// Route based on sub-resource
$action = $request->getParam('id'); // In auth, the 'id' param is actually the action

switch ($action) {
    case 'register':
        if ($method !== 'POST') {
            Response::methodNotAllowed(['POST']);
        }
        handleRegister($request, $db, $auth);
        break;
        
    case 'login':
        if ($method !== 'POST') {
            Response::methodNotAllowed(['POST']);
        }
        handleLogin($request, $db, $auth);
        break;
        
    case 'logout':
        if ($method !== 'POST') {
            Response::methodNotAllowed(['POST']);
        }
        handleLogout($request, $db, $auth);
        break;
        
    case 'refresh':
        if ($method !== 'POST') {
            Response::methodNotAllowed(['POST']);
        }
        handleRefresh($request, $db, $auth);
        break;
        
    case 'verify':
        if ($method !== 'GET') {
            Response::methodNotAllowed(['GET']);
        }
        handleVerify($request, $auth);
        break;
        
    case 'forgot-password':
        if ($method !== 'POST') {
            Response::methodNotAllowed(['POST']);
        }
        handleForgotPassword($request, $db);
        break;
        
    case 'reset-password':
        if ($method !== 'POST') {
            Response::methodNotAllowed(['POST']);
        }
        handleResetPassword($request, $db, $auth);
        break;
        
    default:
        Response::notFound('Auth endpoint not found');
}

/**
 * Handle user registration
 */
function handleRegister($request, $db, $auth) {
    $data = $request->getBody();
    
    // Validate input
    $errors = [];
    
    if (empty($data['email'])) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    }
    
    if (empty($data['password'])) {
        $errors['password'] = 'Password is required';
    } else {
        $passwordValidation = validatePasswordStrength($data['password']);
        if (!$passwordValidation['valid']) {
            $errors['password'] = $passwordValidation['errors'];
        }
    }
    
    if (empty($data['name'])) {
        $errors['name'] = 'Name is required';
    }
    
    if (!empty($errors)) {
        Response::validationError($errors);
    }
    
    // Check if email already exists
    if ($db->exists('users', 'email = :email', ['email' => $data['email']])) {
        Response::error('Email already registered', 'EMAIL_EXISTS', null, 409);
    }
    
    try {
        $db->beginTransaction();
        
        // Create user
        $userId = $db->insert('users', [
            'email' => $data['email'],
            'password' => $auth->hashPassword($data['password']),
            'first_name' => $data['first_name'] ?? $data['name'] ?? '',
            'last_name' => $data['last_name'] ?? '',
            'username' => $data['username'] ?? strtolower(str_replace(' ', '_', $data['email'])),
            'verification_token' => $auth->generateRandomToken()
        ]);
        
        // Generate tokens
        $tokens = $auth->generateTokens($userId, $data['email']);
        
        // Store refresh token
        $db->insert('refresh_tokens', [
            'user_id' => $userId,
            'token_hash' => hash('sha256', $tokens['refresh_token']),
            'expires_at' => date('Y-m-d H:i:s', time() + JWT_REFRESH_TOKEN_EXPIRY)
        ]);
        
        $db->commit();
        
        // Get user data
        $user = $db->select('users', 'id = :id', ['id' => $userId], ['single' => true]);
        unset($user['password'], $user['verification_token'], $user['password_reset_token']);
        
        Response::created([
            'user' => $user,
            'tokens' => $tokens
        ]);
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Registration failed');
    }
}

/**
 * Handle user login
 */
function handleLogin($request, $db, $auth) {
    $data = $request->getBody();
    
    // Validate input
    if (empty($data['email']) || empty($data['password'])) {
        Response::error('Email and password are required', 'MISSING_CREDENTIALS');
    }
    
    // Check rate limit (disabled in development)
    $identifier = $data['email'];
    if (getenv('APP_ENV') !== 'development' && !$auth->checkRateLimit($identifier)) {
        Response::tooManyRequests('Too many login attempts. Please try again later.', LOCKOUT_DURATION);
    }
    
    // Find user
    $user = $db->select('users', 'email = :email', ['email' => $data['email']], ['single' => true]);
    
    if (!$user || !$auth->verifyPassword($data['password'], $user['password'])) {
        $auth->recordLoginAttempt($identifier, false);
        Response::unauthorized('Invalid email or password');
    }
    
    // Check if account is active
    if (!$user['is_active']) {
        Response::forbidden('Account is deactivated');
    }
    
    // Clear login attempts
    $auth->recordLoginAttempt($identifier, true);
    
    try {
        $db->beginTransaction();
        
        // Update last login
        $db->update('users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $user['id']]);
        
        // Generate tokens
        $tokens = $auth->generateTokens($user['id'], $user['email']);
        
        // Store refresh token
        $db->insert('refresh_tokens', [
            'user_id' => $user['id'],
            'token_hash' => hash('sha256', $tokens['refresh_token']),
            'expires_at' => date('Y-m-d H:i:s', time() + JWT_REFRESH_TOKEN_EXPIRY)
        ]);
        
        $db->commit();
        
        // Remove sensitive data
        unset($user['password'], $user['verification_token'], $user['password_reset_token']);
        
        Response::success([
            'user' => $user,
            'tokens' => $tokens
        ], 'Login successful');
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Login failed');
    }
}

/**
 * Handle user logout
 */
function handleLogout($request, $db, $auth) {
    // Authenticate request
    if (!$auth->authenticate($request)) {
        Response::unauthorized();
    }
    
    // Get refresh token
    $refreshToken = $request->getBody('refresh_token');
    
    if ($refreshToken) {
        // Delete refresh token
        $tokenHash = hash('sha256', $refreshToken);
        $db->delete('refresh_tokens', 'token_hash = :hash AND user_id = :user_id', [
            'hash' => $tokenHash,
            'user_id' => $auth->getUserId()
        ]);
    }
    
    Response::success(null, 'Logged out successfully');
}

/**
 * Handle token refresh
 */
function handleRefresh($request, $db, $auth) {
    $refreshToken = $request->getBody('refresh_token');
    
    if (!$refreshToken) {
        Response::error('Refresh token is required', 'MISSING_TOKEN');
    }
    
    // Validate refresh token
    $result = $auth->validateToken($refreshToken, 'refresh');
    
    if (!$result['valid']) {
        Response::unauthorized($result['error']);
    }
    
    $userId = $result['payload']->sub;
    $tokenHash = hash('sha256', $refreshToken);
    
    // Check if token exists in database
    $storedToken = $db->select('refresh_tokens', 
        'token_hash = :hash AND user_id = :user_id AND expires_at > NOW()', 
        ['hash' => $tokenHash, 'user_id' => $userId], 
        ['single' => true]
    );
    
    if (!$storedToken) {
        Response::unauthorized('Invalid refresh token');
    }
    
    // Get user
    $user = $db->select('users', 'id = :id', ['id' => $userId], ['single' => true]);
    
    if (!$user || !$user['is_active']) {
        Response::unauthorized('User not found or inactive');
    }
    
    try {
        $db->beginTransaction();
        
        // Delete old refresh token
        $db->delete('refresh_tokens', 'id = :id', ['id' => $storedToken['id']]);
        
        // Generate new tokens
        $tokens = $auth->generateTokens($user['id'], $user['email']);
        
        // Store new refresh token
        $db->insert('refresh_tokens', [
            'user_id' => $user['id'],
            'token_hash' => hash('sha256', $tokens['refresh_token']),
            'expires_at' => date('Y-m-d H:i:s', time() + JWT_REFRESH_TOKEN_EXPIRY)
        ]);
        
        $db->commit();
        
        Response::success([
            'tokens' => $tokens
        ], 'Token refreshed successfully');
        
    } catch (Exception $e) {
        $db->rollback();
        Response::serverError('Token refresh failed');
    }
}

/**
 * Handle token verification
 */
function handleVerify($request, $auth) {
    if (!$auth->authenticate($request)) {
        Response::unauthorized();
    }
    
    $user = $auth->getUser();
    
    if (!$user) {
        Response::unauthorized('User not found');
    }
    
    // Remove sensitive data
    unset($user['password_hash'], $user['email_verification_token'], $user['password_reset_token']);
    
    Response::success([
        'valid' => true,
        'user' => $user
    ], 'Token is valid');
}

/**
 * Handle forgot password
 */
function handleForgotPassword($request, $db) {
    $email = $request->getBody('email');
    
    if (!$email) {
        Response::error('Email is required', 'MISSING_EMAIL');
    }
    
    // Always return success to prevent email enumeration
    $user = $db->select('users', 'email = :email', ['email' => $email], ['single' => true]);
    
    if ($user) {
        $resetToken = Auth::getInstance()->generateRandomToken();
        $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 hour
        
        $db->update('users', [
            'password_reset_token' => $resetToken,
            'password_reset_expires' => $expiresAt
        ], 'id = :id', ['id' => $user['id']]);
        
        // TODO: Send email with reset link
        // For now, include token in response (remove in production)
        if (getenv('APP_ENV') === 'development') {
            Response::success([
                'reset_token' => $resetToken
            ], 'Password reset email sent (dev mode - token included)');
        }
    }
    
    Response::success(null, 'If the email exists, a password reset link has been sent');
}

/**
 * Handle password reset
 */
function handleResetPassword($request, $db, $auth) {
    $data = $request->getBody();
    
    if (empty($data['token']) || empty($data['password'])) {
        Response::error('Token and new password are required', 'MISSING_DATA');
    }
    
    // Validate password
    $passwordValidation = validatePasswordStrength($data['password']);
    if (!$passwordValidation['valid']) {
        Response::validationError(['password' => $passwordValidation['errors']]);
    }
    
    // Find user with valid token
    $user = $db->select('users', 
        'password_reset_token = :token AND password_reset_expires > NOW()', 
        ['token' => $data['token']], 
        ['single' => true]
    );
    
    if (!$user) {
        Response::error('Invalid or expired reset token', 'INVALID_TOKEN');
    }
    
    // Update password
    $db->update('users', [
        'password' => $auth->hashPassword($data['password']),
        'password_reset_token' => null,
        'password_reset_expires' => null
    ], 'id = :id', ['id' => $user['id']]);
    
    Response::success(null, 'Password reset successfully');
}