<?php
// Public endpoint to accept contact form submissions and create admin notifications
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$name = sanitize($_POST['name'] ?? '');
$email = sanitize($_POST['email'] ?? '');
$phone = sanitize($_POST['phone'] ?? '');
$subject = sanitize($_POST['subject'] ?? '');
$message_body = sanitize($_POST['message'] ?? '');

if (empty($name) || empty($email) || empty($subject) || empty($message_body)) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

if (!validateEmail($email)) {
    echo json_encode(['success' => false, 'message' => 'Please provide a valid email address.']);
    exit;
}

if (!empty($phone) && !validatePhone($phone)) {
    echo json_encode(['success' => false, 'message' => 'Please provide a valid phone number.']);
    exit;
}

// Construct notification title & message for admins
$title = "Website Contact: " . substr($subject, 0, 120);
$full_message = "Name: " . $name . "\n";
$full_message .= "Email: " . $email . "\n";
if (!empty($phone)) $full_message .= "Phone: " . $phone . "\n";
$full_message .= "\nMessage:\n" . $message_body;

try {
    // Find active admin users
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_type = 'admin' AND is_active = 1");
    $stmt->execute();
    $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($admins)) {
        // Fallback: try any active users
        $stmt2 = $pdo->prepare("SELECT user_id FROM users WHERE is_active = 1");
        $stmt2->execute();
        $admins = $stmt2->fetchAll(PDO::FETCH_COLUMN);
    }

    $sent = 0;
    foreach ($admins as $admin_id) {
        if (empty($admin_id) || !is_numeric($admin_id)) continue;
        $ok = sendNotification($admin_id, $title, $full_message, 'contact', null);
        if ($ok) $sent++;
    }

    // Log audit (public action by anonymous user -> user_id = 0)
    if (function_exists('logAudit')) {
        logAudit(0, 'Contact Form Submission', 'notifications', null, null, ['name' => $name, 'email' => $email, 'phone' => $phone, 'subject' => $subject]);
    }

    if ($sent > 0) {
        echo json_encode(['success' => true, 'message' => 'Your message was sent successfully. Thank you!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Could not deliver message to admins. Please try again later.']);
    }
} catch (Exception $e) {
    error_log('Contact submit error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error. Try again later.']);
}
