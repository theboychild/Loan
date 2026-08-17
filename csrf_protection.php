<?php
/**
 * CSRF Token Functions
 * Provides cross-site request forgery protection via token generation and verification
 */

/**
 * Generate a CSRF token for forms and store in session
 * Must be called after session_start()
 * @return string The CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token']) || empty($_SESSION['csrf_token_time'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Get the current CSRF token from session
 * @return string The CSRF token or empty string if not set
 */
function getCSRFToken() {
    return $_SESSION['csrf_token'] ?? '';
}

/**
 * Verify CSRF token from POST/GET request
 * @param string $token_name The name of the form field containing the token (default: 'csrf_token')
 * @return bool True if token is valid, false otherwise
 */
function verifyCSRFToken($token_name = 'csrf_token') {
    // Get token from POST or GET
    $submitted_token = $_POST[$token_name] ?? $_GET[$token_name] ?? '';
    $session_token = $_SESSION['csrf_token'] ?? '';
    
    if (empty($submitted_token) || empty($session_token)) {
        error_log("CSRF check failed: missing token. Submitted: " . (!empty($submitted_token) ? 'yes' : 'no') . ", Session: " . (!empty($session_token) ? 'yes' : 'no'));
        return false;
    }
    
    // Use hash_equals for timing-safe comparison
    if (!hash_equals($session_token, $submitted_token)) {
        error_log("CSRF token mismatch. IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        return false;
    }
    
    // Check token age (expire after 1 hour for security)
    $token_age = time() - ($_SESSION['csrf_token_time'] ?? 0);
    if ($token_age > 3600) {
        error_log("CSRF token expired. Age: {$token_age} seconds");
        // Regenerate new token
        unset($_SESSION['csrf_token']);
        unset($_SESSION['csrf_token_time']);
        return false;
    }
    
    return true;
}

/**
 * Require valid CSRF token or reject request with 403
 * @param string $token_name The name of the form field containing the token
 */
function requireValidCSRFToken($token_name = 'csrf_token') {
    if (!verifyCSRFToken($token_name)) {
        http_response_code(403);
        error_log("CSRF validation failed. User: " . ($_SESSION['user_id'] ?? 'unknown') . ", IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        die(json_encode(['success' => false, 'message' => 'Security token validation failed. Please try again.']));
    }
}

?>
