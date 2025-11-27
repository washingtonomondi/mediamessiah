<?php
require_once 'auth.php';

// Set proper JSON header
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            throw new Exception('Invalid JSON input');
        }
        
        if (!isset($input['username']) || !isset($input['password'])) {
            throw new Exception('Username and password are required');
        }
        
        $username = trim($input['username']);
        $password = $input['password'];
        
        if (empty($username)) {
            throw new Exception('Username cannot be empty');
        }
        
        $auth = new SimpleAdminAuth();
        $result = $auth->login($username, $password);
        
        echo json_encode($result);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Login error: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Method not allowed. Use POST.'
    ]);
}
?>