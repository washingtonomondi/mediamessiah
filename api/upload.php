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

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "Please login first"]);
    exit();
}

if (!isset($_FILES['video'])) {
    http_response_code(400);
    echo json_encode(["error" => "No file uploaded"]);
    exit();
}

// Create uploads directory if it doesn't exist
$uploadDir = '../uploads/original/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$filename = uniqid() . '_' . basename($_FILES['video']['name']);
$filePath = $uploadDir . $filename;

// Check file size (limit to 100MB)
if ($_FILES['video']['size'] > 100 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(["error" => "File too large. Maximum size is 100MB."]);
    exit();
}

// Move uploaded file
if (move_uploaded_file($_FILES['video']['tmp_name'], $filePath)) {
    // Save to database
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "INSERT INTO media_files SET user_id=:user_id, filename=:filename, 
              original_name=:original_name, file_path=:file_path, file_size=:file_size";
    $stmt = $db->prepare($query);
    $stmt->execute([
        'user_id' => $_SESSION['user_id'],
        'filename' => $filename,
        'original_name' => $_FILES['video']['name'],
        'file_path' => $filePath,
        'file_size' => $_FILES['video']['size']
    ]);
    
    $mediaId = $db->lastInsertId();
    
    // Update status to ready
    $updateQuery = "UPDATE media_files SET status='ready' WHERE id=:id";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->execute(['id' => $mediaId]);
    
    echo json_encode([
        "success" => true,
        "message" => "File uploaded successfully",
        "media_id" => $mediaId,
        "filename" => $_FILES['video']['name']
    ]);
} else {
    http_response_code(500);
    echo json_encode(["error" => "File upload failed"]);
}
?>