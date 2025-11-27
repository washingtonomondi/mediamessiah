<?php
require_once 'auth.php';

header('Content-Type: application/json');

$auth = new SimpleAdminAuth();
$auth->requireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Use your actual column names: password_hash instead of password
        $stmt = $conn->query("
            SELECT id, username, email, storage_limit_gb, storage_used_gb, is_active, created_at
            FROM users 
            ORDER BY created_at DESC
        ");
        $users = $stmt->fetchAll();
        
        echo json_encode($users);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle user updates
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $db = new Database();
        $conn = $db->getConnection();
        
        if (isset($input['action'])) {
            switch ($input['action']) {
                case 'update_storage':
                    $stmt = $conn->prepare("UPDATE users SET storage_limit_gb = ? WHERE id = ?");
                    $stmt->execute([$input['storage_limit'], $input['user_id']]);
                    break;
                    
                case 'toggle_status':
                    $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
                    $stmt->execute([$input['is_active'], $input['user_id']]);
                    break;
                    
                case 'delete_user':
                    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$input['user_id']]);
                    break;
            }
            
            // Log the action
            $log_stmt = $conn->prepare("INSERT INTO system_logs (log_type, message, user_id, ip_address) VALUES ('admin_action', ?, ?, ?)");
            $log_stmt->execute([$input['action'] . ' performed', $input['user_id'], $_SERVER['REMOTE_ADDR']]);
            
            echo json_encode(['success' => true, 'message' => 'Action completed successfully']);
        }
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>