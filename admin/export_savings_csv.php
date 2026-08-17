<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdmin();

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="savings_export_' . date('Ymd_His') . '.csv"');

$out = fopen('php://output', 'w');
// Header
fputcsv($out, ['Savings ID','Customer ID','Customer Name','Initial Deposit','Balance','Status','Created At']);

$stmt = $pdo->prepare("SELECT s.*, sc.customer_name FROM savings_accounts s LEFT JOIN savings_customers sc ON s.savings_customer_id = sc.savings_customer_id ORDER BY s.savings_id DESC");
$stmt->execute();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $balance = getSavingsBalance($row['savings_id']);
    fputcsv($out, [
        $row['savings_id'],
        $row['savings_customer_id'],
        $row['customer_name'],
        number_format($row['initial_deposit'],2,'.',''),
        number_format($balance,2,'.',''),
        $row['status'],
        $row['created_at']
    ]);
}

fclose($out);
exit;
