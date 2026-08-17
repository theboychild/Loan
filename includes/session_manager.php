<?php
// session_manager.php - Central session management for LMS

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fallback: Try to fetch session info from LMS API if session is missing
function ensureSessionFromLMS() {
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_type'])) {
        $api_url = 'http://localhost/Web/Uploaded/api/check_session.php?action=check';
        $response = @file_get_contents($api_url);
        if ($response) {
            $data = json_decode($response, true);
            if (isset($data['status']) && $data['status'] === 'active') {
                $_SESSION['user_id'] = $data['user_id'];
                $_SESSION['user_type'] = $data['user_type'];
                $_SESSION['username'] = $data['username'] ?? '';
                return true;
            }
        }
        return false;
    }
    return true;
}

// Call this function at the top of any page in LMS
if (!ensureSessionFromLMS()) {
    header('Location: /login.php');
    exit();
}

// Now $_SESSION['user_id'] and $_SESSION['user_type'] are guaranteed
