<?php
session_start();
require_once '../config.php';
require_once '../functions.php';

$officer_id = isset($_GET['officer_id']) ? intval($_GET['officer_id']) : null;

header('Content-Type: text/plain; charset=utf-8');

try {
    echo "Officer Loans Check\n";
    echo "-------------------\n";

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM loans");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    echo "Total loans in system: " . $total . "\n\n";

    echo "All loans (latest 50):\n";
    $stmt = $pdo->query("SELECT loan_id, customer_id, officer_id, status, loan_amount, created_at FROM loans ORDER BY loan_id DESC LIMIT 50");
    $all = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($all as $r) {
        echo "Loan {$r['loan_id']}: status='{$r['status']}' officer_id={$r['officer_id']} customer_id={$r['customer_id']} amount={$r['loan_amount']} created={$r['created_at']}\n";
    }

    echo "\n\n";
    if ($officer_id !== null) {
        echo "Loans assigned to officer_id={$officer_id}:\n";
        $stmt = $pdo->prepare("SELECT loan_id, customer_id, status, loan_amount, created_at FROM loans WHERE officer_id = ? ORDER BY loan_id DESC LIMIT 100");
        $stmt->execute([$officer_id]);
        $by = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Count: " . count($by) . "\n";
        foreach ($by as $r) {
            echo "Loan {$r['loan_id']}: status='{$r['status']}' customer_id={$r['customer_id']} amount={$r['loan_amount']} created={$r['created_at']}\n";
        }
    } else {
        echo "(Pass ?officer_id=3 to filter by officer)\n";
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

?>