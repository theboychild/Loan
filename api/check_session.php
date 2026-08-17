<?php
/**
 * Check Session & Re-authenticate Endpoint
 * Validates current session and allows re-authentication
 */

session_start();
require_once '../config.php';
require_once '../functions.php';

header('Content-Type: application/json');

// Get request method and action
$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    if ($action === 'check') {
        // Check if user is logged in
        if (isset($_SESSION['user_id'])) {
            echo json_encode([
                'status' => 'active',
                'user_id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'] ?? '',
                'user_type' => $_SESSION['user_type'] ?? ''
            ]);
        } else {
            echo json_encode([
                'status' => 'expired',
                'message' => 'Session expired. Please re-authenticate.'
            ]);
        }
    } elseif ($action === 'reauth') {
        // Re-authenticate user
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            http_response_code(400);
            echo json_encode([
                'status' => 'error',
                'message' => 'Username and password required.'
            ]);
            exit();
        }

        // Find user by username
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            http_response_code(401);
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid username or password.'
            ]);
            exit();
        }

        // Verify password
        if (!password_verify($password, $user['password'])) {
            http_response_code(401);
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid username or password.'
            ]);
            exit();
        }

        // Check if user is active
        if (!$user['is_active']) {
            http_response_code(403);
            echo json_encode([
                'status' => 'error',
                'message' => 'Your account has been deactivated.'
            ]);
            exit();
        }

        // Re-establish session
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['user_type'] = $user['user_type'];
        // Profile pictures were removed; do not set profile_picture in session.
        $_SESSION['theme'] = $user['theme_preference'] ?? 'light';

        logAudit($user['user_id'], 'Re-authenticate', null, null, null, null);

        echo json_encode([
            'status' => 'success',
            'message' => 'Successfully re-authenticated.',
            'user_id' => $user['user_id'],
            'user_type' => $user['user_type']
        ]);
    } else {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid action.'
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Server error.'
    ]);
}
?>
