<?php
require_once 'auth.php';

header('Content-Type: application/json');

$auth = new SimpleAdminAuth();
$auth->requireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->query("SELECT * FROM admin_settings");
        $settings = $stmt->fetchAll();
        
        echo json_encode($settings);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update settings
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("
            INSERT INTO admin_settings (setting_key, setting_value, description) 
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            setting_value = VALUES(setting_value),
            updated_at = NOW()
        ");
        
        $stmt->execute([$input['key'], $input['value'], $input['description']]);
        
        echo json_encode(['success' => true, 'message' => 'Setting updated successfully']);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>