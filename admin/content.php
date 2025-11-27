<?php
require_once 'auth.php';

header('Content-Type: application/json');

$auth = new SimpleAdminAuth();
$auth->requireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Use your actual column names
        $stmt = $conn->query("
            SELECT m.*, u.username 
            FROM media_files m 
            LEFT JOIN users u ON m.user_id = u.id 
            ORDER BY m.uploaded_at DESC
        ");
        $content = $stmt->fetchAll();
        
        echo json_encode($content);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle content management
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $db = new Database();
        $conn = $db->getConnection();
        
        if (isset($input['action'])) {
            switch ($input['action']) {
                case 'update_status':
                    $stmt = $conn->prepare("UPDATE media_files SET status = ? WHERE id = ?");
                    $stmt->execute([$input['status'], $input['media_id']]);
                    break;
                    
                case 'delete_media':
                    $stmt = $conn->prepare("DELETE FROM media_files WHERE id = ?");
                    $stmt->execute([$input['media_id']]);
                    break;
            }
            
            echo json_encode(['success' => true, 'message' => 'Action completed successfully']);
        }
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>