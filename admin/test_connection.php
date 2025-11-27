<?php
// test_connection.php - Test different credentials
$credentials = [
    ['host' => 'localhost', 'user' => 'root', 'pass' => '', 'db' => 'media_streaming'],
    ['host' => 'localhost', 'user' => 'root', 'pass' => 'root', 'db' => 'media_streaming'],
    ['host' => 'localhost', 'user' => 'root', 'pass' => 'password', 'db' => 'media_streaming'],
];

foreach ($credentials as $cred) {
    echo "Testing: {$cred['user']}/{$cred['pass']}... ";
    
    try {
        $pdo = new PDO(
            "mysql:host={$cred['host']};dbname={$cred['db']};charset=utf8mb4",
            $cred['user'],
            $cred['pass']
        );
        echo "SUCCESS! ✅<br>";
        echo "Use these credentials in your config.php:<br>";
        echo "DB_USER = '{$cred['user']}'<br>";
        echo "DB_PASS = '{$cred['pass']}'<br>";
        break;
    } catch (PDOException $e) {
        echo "FAILED ❌ - " . $e->getMessage() . "<br>";
    }
}
?>