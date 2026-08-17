<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';
requireLogin();

header('Content-Type: application/json');
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $count = (int)$stmt->fetchColumn();
    echo json_encode(['success' => true, 'unread_count' => $count]);
} catch (PDOException $e) {
    error_log('get_unread_count error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
