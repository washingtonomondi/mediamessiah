<?php
// Add this at the very top of your PHP files (after <?php)
header('Access-Control-Allow-Origin: http://localhost'); // Your frontend URL
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}
include '../config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo "Please login first";
    exit();
}

$mediaId = $_GET['id'] ?? null;

if (!$mediaId) {
    http_response_code(400);
    echo "Video ID required";
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Verify user owns this video
$query = "SELECT file_path, original_name FROM media_files WHERE id = :id AND user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->execute(['id' => $mediaId, 'user_id' => $_SESSION['user_id']]);
$video = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$video) {
    http_response_code(404);
    echo "Video not found or access denied";
    exit();
}

$filePath = $video['file_path'];

if (file_exists($filePath)) {
    $mimeType = mime_content_type($filePath);
    $fileSize = filesize($filePath);
    
    // Set headers for streaming
    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . $fileSize);
    header('Content-Disposition: inline; filename="' . $video['original_name'] . '"');
    header('Accept-Ranges: bytes');
    
    // Simple file streaming
    readfile($filePath);
    exit;
} else {
    http_response_code(404);
    echo "Video file not found on server";
}
?>