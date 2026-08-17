<?php
require_once 'config.php';

try {
    // Check users table structure and content
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Users columns: " . implode(', ', $columns) . "\n";

    // Check if an admin exists
    $stmt = $pdo->query("SELECT user_id, username, email, user_type FROM users WHERE user_type = 'admin'");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $hash = password_hash('admin123', PASSWORD_BCRYPT);

    if (!empty($admins)) {
        // Update existing admin
        $admin_id = $admins[0]['user_id'];
        $update = $pdo->prepare("UPDATE users SET email = ?, password = ?, user_type = 'admin', is_active = 1 WHERE user_id = ?");
        $update->execute(['admin@gmail.com', $hash, $admin_id]);
        echo "Updated existing admin (ID: $admin_id) to email: admin@gmail.com, password: admin123\n";
    } else {
        // Check if any user with admin@gmail.com exists
        $chk = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $chk->execute(['admin@gmail.com']);
        $existing_user = $chk->fetch(PDO::FETCH_ASSOC);

        if ($existing_user) {
            $update = $pdo->prepare("UPDATE users SET password = ?, user_type = 'admin', is_active = 1 WHERE user_id = ?");
            $update->execute([$hash, $existing_user['user_id']]);
            echo "Updated existing user (ID: {$existing_user['user_id']}) to admin role and reset password.\n";
        } else {
            // Insert new admin user
            $insert = $pdo->prepare("INSERT INTO users (username, email, phone, password, user_type, is_active, created_at) VALUES ('Admin', 'admin@gmail.com', '0700000000', ?, 'admin', 1, NOW())");
            $insert->execute([$hash]);
            echo "Inserted new admin user with email: admin@gmail.com, password: admin123\n";
        }
    }

    // Also check if admins table exists (some schemas had a separate admins table)
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('admins', $tables)) {
        $stmt_a = $pdo->query("SELECT * FROM admins");
        $admins_tbl = $stmt_a->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($admins_tbl)) {
            $update_a = $pdo->prepare("UPDATE admins SET email = ?, password = ? WHERE admin_id = ?");
            $update_a->execute(['admin@gmail.com', $hash, $admins_tbl[0]['admin_id']]);
            echo "Also updated record in admins table.\n";
        }
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
