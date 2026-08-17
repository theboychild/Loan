<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';
requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Invalid request method']);
    exit;
}

$recipient_type = $_POST['recipient_type'] ?? 'all';
$selected_users = $_POST['selected_users'] ?? [];
$title = isset($_POST['title']) ? sanitize($_POST['title']) : '';
$message = isset($_POST['message']) ? sanitize($_POST['message']) : '';
$notification_type = $_POST['notification_type'] ?? 'system';

if (empty($title) || empty($message)) {
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Title and message are required']);
    exit;
}

$sent_count = 0;
try {
    if ($recipient_type === 'all') {
        $stmt = $pdo->query("SELECT user_id FROM users WHERE is_active = 1");
        $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } elseif ($recipient_type === 'officers') {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_type = 'officer' AND is_active = 1");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } elseif ($recipient_type === 'customers') {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_type = 'customer' AND is_active = 1");
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } else {
        $users = array_map('intval', (array)$selected_users);
    }

    foreach ($users as $recipient_user_id) {
        if (empty($recipient_user_id) || !is_numeric($recipient_user_id)) continue;
        // Prevent sending notification to self
        if ($recipient_user_id == $_SESSION['user_id']) continue;
        $user_check = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ?");
        $user_check->execute([$recipient_user_id]);
        if (!$user_check->fetch()) continue;
        $ok = sendNotification($recipient_user_id, $title, $message, $notification_type, $_SESSION['user_id']);
        if ($ok) $sent_count++;
    }

    logAudit($_SESSION['user_id'], 'Send Notification (AJAX)', 'notifications', null, null, ['recipient_type' => $recipient_type, 'recipient_count' => $sent_count, 'title' => $title]);

    echo json_encode(['success' => true, 'status' => 'success', 'sent_count' => $sent_count, 'message' => "Notification sent to $sent_count user(s)"]);
} catch (PDOException $e) {
    error_log('AJAX send notification error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'status' => 'error', 'message' => 'Database error']);
}
