<?php
require_once 'database.php';

class SimpleAdminAuth {
    private $db;
    private $conn;
    
    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }
    
    public function login($username, $password) {
        try {
            // Get the secret password from database
            $stmt = $this->conn->prepare("
                SELECT setting_value 
                FROM admin_settings 
                WHERE setting_key = 'admin_secret_password'
            ");
            $stmt->execute();
            $result = $stmt->fetch();
            
            if (!$result) {
                return array('success' => false, 'message' => 'Admin system not configured');
            }
            
            $secretPasswordHash = $result['setting_value'];
            
            // Verify password against the secret password
            if (password_verify($password, $secretPasswordHash)) {
                // Password is correct - any username is acceptable
                if (session_status() == PHP_SESSION_NONE) {
                    session_start();
                }
                
                // Create session
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_username'] = $username;
                $_SESSION['admin_login_time'] = time();
                
                // Create session token for API calls
                $sessionToken = bin2hex(openssl_random_pseudo_bytes(32));
                $_SESSION['admin_session_token'] = $sessionToken;
                
                // Store session in database
                $this->storeSession($username, $sessionToken);
                
                return array(
                    'success' => true, 
                    'admin' => array(
                        'username' => $username,
                        'session_token' => $sessionToken
                    ),
                    'message' => 'Admin login successful!'
                );
            } else {
                return array(
                    'success' => false, 
                    'message' => 'Invalid admin password'
                );
            }
            
        } catch (Exception $e) {
            error_log("Admin login error: " . $e->getMessage());
            return array(
                'success' => false, 
                'message' => 'Login service temporarily unavailable'
            );
        }
    }
    
    private function storeSession($username, $sessionToken) {
        try {
            $expiresAt = date('Y-m-d H:i:s', time() + ADMIN_SESSION_TIMEOUT);
            
            $stmt = $this->conn->prepare("
                INSERT INTO admin_sessions (username, session_token, ip_address, expires_at) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute(array(
                $username, 
                $sessionToken,
                $_SERVER['REMOTE_ADDR'],
                $expiresAt
            ));
        } catch (Exception $e) {
            error_log("Store session error: " . $e->getMessage());
        }
    }
}
?>