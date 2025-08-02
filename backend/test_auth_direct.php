<?php
// Force error display
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Set environment
putenv('APP_ENV=development');

// Define constants
define('API_ACCESS', true);
define('REQUEST_ID', uniqid('req_', true));

// Mock server variables for Request class
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/beyondtrailtales/backend/api/v1/auth/login';
$_SERVER['HTTP_HOST'] = 'localhost';

// Set POST data
$_POST = [];
$inputData = json_encode([
    'email' => 'demo@beyondtrailtales.com',
    'password' => 'demo123'
]);

// Mock php://input
stream_wrapper_unregister("php");
stream_wrapper_register("php", "MockPhpStream");

class MockPhpStream {
    private static $data = '';
    
    public static function setData($data) {
        self::$data = $data;
    }
    
    public function stream_open($path, $mode, $options, &$opened_path) {
        return true;
    }
    
    public function stream_read($count) {
        $data = substr(self::$data, 0, $count);
        self::$data = substr(self::$data, $count);
        return $data;
    }
    
    public function stream_eof() {
        return empty(self::$data);
    }
    
    public function stream_stat() {
        return [];
    }
}

MockPhpStream::setData($inputData);

try {
    // Load autoloader
    require_once __DIR__ . '/vendor/autoload.php';
    
    // Register custom autoloader
    spl_autoload_register(function ($class) {
        $prefix = 'BeyondTrailTales\\';
        $base_dir = __DIR__ . '/';
        
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            return;
        }
        
        $relative_class = substr($class, $len);
        $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
        
        if (file_exists($file)) {
            require $file;
        }
    });
    
    // Load core files
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/config/auth.php';
    
    // Create request object
    use BeyondTrailTales\Core\Request;
    use BeyondTrailTales\Core\Database;
    use BeyondTrailTales\Core\Auth;
    use BeyondTrailTales\Core\Response;
    
    $request = new Request();
    
    // Get instances
    $db = Database::getInstance();
    $auth = Auth::getInstance();
    
    // Execute login directly
    $data = $request->getBody();
    
    echo "Login attempt for: " . $data['email'] . "\n";
    
    // Find user
    $user = $db->select('users', 'email = :email', ['email' => $data['email']], ['single' => true]);
    
    if ($user) {
        echo "User found: " . $user['username'] . "\n";
        echo "Password verification: ";
        
        $passwordMatch = $auth->verifyPassword($data['password'], $user['password']);
        echo $passwordMatch ? "SUCCESS\n" : "FAILED\n";
        
        if ($passwordMatch) {
            // Generate tokens
            $tokens = $auth->generateTokens($user['id'], $user['email']);
            echo "Tokens generated successfully!\n";
            echo "Access token: " . substr($tokens['access_token'], 0, 20) . "...\n";
        }
    } else {
        echo "User not found\n";
    }
    
} catch (Exception $e) {
    echo "\nError: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "\nTrace:\n" . $e->getTraceAsString() . "\n";
}

// Restore original stream wrapper
stream_wrapper_restore("php");