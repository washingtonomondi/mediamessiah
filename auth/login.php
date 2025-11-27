<?php
include '../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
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

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['username']) || !isset($input['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Username and password required']);
    exit();
}

$username = trim($input['username']);
$password = $input['password'];

$database = new Database();
$db = $database->getConnection();

$query = "SELECT id, username, password_hash FROM users WHERE username = :username";
$stmt = $db->prepare($query);
$stmt->execute(['username' => $username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid username or password'
    ]);
    exit();
}

// Check if password is hashed or plain text
$isPasswordHashed = password_verify($password, $user['password_hash']);
$isPlainTextMatch = ($password === $user['password_hash']);

if ($isPasswordHashed) {
    // Password is properly hashed and verified
    session_start();
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    
    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'user' => [
            'id' => $user['id'],
            'username' => $user['username']
        ]
    ]);
} elseif ($isPlainTextMatch) {
    // Password is stored in plain text - we need to hash it and update the database
    error_log("SECURITY WARNING: User " . $user['username'] . " has plain text password. Migrating to hashed password.");
    
    // Hash the plain text password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Update the user's password to hashed version
    $updateQuery = "UPDATE users SET password_hash = :password_hash WHERE id = :id";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->execute([
        'password_hash' => $hashedPassword,
        'id' => $user['id']
    ]);
    
    // Log the user in
    session_start();
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    
    echo json_encode([
        'success' => true,
        'message' => 'Login successful (password security upgraded)',
        'user' => [
            'id' => $user['id'],
            'username' => $user['username']
        ]
    ]);
} else {
    // Neither hashed nor plain text password matches
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid username or password'
    ]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <script src="js/app.js"></script>
</head>
<body>
    <div class="login-container">
        <h2>Login</h2>
        <form id="loginForm">
            <div>
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div>
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit">Login</button>
        </form>
        <div id="message"></div>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            const messageDiv = document.getElementById('message');
            
            const result = await auth.handleLogin(username, password);
            
            if (result.success) {
                messageDiv.innerHTML = '<p style="color: green;">Login successful! Redirecting...</p>';
                setTimeout(() => {
                    window.location.href = 'dashboard.php';
                }, 1000);
            } else {
                messageDiv.innerHTML = `<p style="color: red;">${result.message}</p>`;
            }
        });
    </script>
</body>
</html>