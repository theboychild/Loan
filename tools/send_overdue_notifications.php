<?php
// This script sends overdue loan notifications to admin and respective officer at midnight
define('MIDNIGHT_CRON', true);
require_once '../config.php';
require_once '../functions.php';

$today = date('Y-m-d');

// Get all overdue loans
$sql = "SELECT l.*, o.user_id AS officer_user_id, a.user_id AS admin_user_id
        FROM loans l
        LEFT JOIN users o ON l.officer_id = o.user_id
        LEFT JOIN users a ON a.role = 'admin'
        WHERE l.status = 'overdue'";
$stmt = $pdo->query($sql);
$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($loans as $loan) {
    $loan_id = $loan['loan_id'];
    $customer_name = $loan['customer_name'] ?? '';
    $officer_id = $loan['officer_user_id'] ?? null;
    $admin_id = $loan['admin_user_id'] ?? null;
    $title = "Loan #$loan_id is overdue";
    $message = "Loan #$loan_id for $customer_name is overdue as of $today. Please take necessary action.";
    // Notify officer
    if ($officer_id) {
        sendNotification($officer_id, $title, $message, 'loan', null);
    }
    // Notify admin
    if ($admin_id) {
        sendNotification($admin_id, $title, $message, 'loan', null);
    }
}

echo "Overdue notifications sent.";
