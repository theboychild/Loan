<?php
require_once 'config.php';

$stmt = $pdo->prepare('SELECT user_id, username, email, user_type, is_active FROM users WHERE email = ?');
$stmt->execute(['admin@gmail.com']);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

echo "Admin Account Details:\n";
print_r($user);

// Verify password
if ($user) {
    $pwd_stmt = $pdo->prepare('SELECT password FROM users WHERE user_id = ?');
    $pwd_stmt->execute([$user['user_id']]);
    $hash = $pwd_stmt->fetchColumn();
    $valid = password_verify('admin123', $hash);
    echo "Password verification ('admin123'): " . ($valid ? "SUCCESS" : "FAILED") . "\n";
}
