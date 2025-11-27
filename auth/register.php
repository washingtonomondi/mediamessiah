<?php
include '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Fixed duplicate header
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Check if we're receiving form data instead of JSON
if (empty($input) && !empty($_POST)) {
    $input = $_POST;
}

if (!isset($input['username']) || !isset($input['email']) || !isset($input['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit();
}

$database = new Database();
$db = $database->getConnection();

$username = trim($input['username']);
$email = trim($input['email']);
$password = $input['password'];

// Validate username length
if (strlen($username) < 3) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Username must be at least 3 characters long'
    ]);
    exit();
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid email format'
    ]);
    exit();
}

// Validate password length
if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Password must be at least 6 characters long'
    ]);
    exit();
}

try {
    // Check if user exists
    $check_query = "SELECT id FROM users WHERE username = :username OR email = :email";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->execute(['username' => $username, 'email' => $email]);

    if ($check_stmt->rowCount() > 0) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Username or email already exists'
        ]);
        exit();
    }

    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user
    $query = "INSERT INTO users (username, email, password_hash, created_at) 
              VALUES (:username, :email, :password_hash, NOW())";
    $stmt = $db->prepare($query);
    
    $params = [
        'username' => $username, 
        'email' => $email, 
        'password_hash' => $password_hash
    ];
    
    if ($stmt->execute($params)) {
        // Get the newly created user ID
        $user_id = $db->lastInsertId();
        
        // Create user directories
        $upload_dir = "../uploads/users/$user_id/";
        $thumb_dir = "../uploads/thumbnails/$user_id/";
        
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        if (!file_exists($thumb_dir)) {
            mkdir($thumb_dir, 0755, true);
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'User registered successfully',
            'user_id' => $user_id,
            'username' => $username
        ]);
    } else {
        throw new Exception('Database insertion failed');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Registration failed: ' . $e->getMessage()
    ]);
}
?>