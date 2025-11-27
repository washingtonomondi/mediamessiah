<?php
require_once 'auth.php';

header('Content-Type: application/json');

$auth = new SimpleAdminAuth();
$auth->requireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
        
        $stmt = $conn->prepare("
            SELECT l.*, u.username 
            FROM system_logs l 
            LEFT JOIN users u ON l.user_id = u.id 
            ORDER BY l.created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $logs = $stmt->fetchAll();
        
        echo json_encode($logs);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>