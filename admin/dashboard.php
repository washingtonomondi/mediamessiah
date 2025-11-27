<?php
require_once 'auth.php';

header('Content-Type: application/json');

$auth = new SimpleAdminAuth();
$auth->requireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Get real-time statistics - using your actual column names
        $stats = [];
        
        // Total users
        $stmt = $conn->query("SELECT COUNT(*) as total_users FROM users");
        $stats['total_users'] = $stmt->fetch()['total_users'];
        
        // Active users
        $stmt = $conn->query("SELECT COUNT(*) as active_users FROM users WHERE is_active = 1");
        $stats['active_users'] = $stmt->fetch()['active_users'];
        
        // Total media files
        $stmt = $conn->query("SELECT COUNT(*) as total_media FROM media_files");
        $stats['total_media'] = $stmt->fetch()['total_media'];
        
        // Storage used
        $stmt = $conn->query("SELECT SUM(storage_used_gb) as total_storage FROM users");
        $result = $stmt->fetch();
        $stats['storage_used'] = $result['total_storage'] ?: 0;
        
        // Active sessions
        $stmt = $conn->query("SELECT COUNT(*) as active_sessions FROM admin_sessions WHERE expires_at > NOW()");
        $stats['active_sessions'] = $stmt->fetch()['active_sessions'];
        
        // Recent activities
        $stmt = $conn->query("SELECT * FROM system_logs ORDER BY created_at DESC LIMIT 10");
        $stats['recent_activities'] = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'stats' => $stats
        ]);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>