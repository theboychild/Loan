<?php
require_once 'config.php';

try {
    $stmt = $pdo->query("SELECT user_id, username, email, user_type FROM users WHERE user_type = 'admin'");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Current Admin Users:\n";
    print_r($admins);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
