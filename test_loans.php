<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

// Check total loans
$stmt = $pdo->query('SELECT COUNT(*) as total FROM loans');
$result = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Total loans in database: " . $result['total'] . "\n";

// Check loans
$stmt = $pdo->query('SELECT loan_id, customer_id, officer_id, status, created_at FROM loans ORDER BY created_at DESC LIMIT 10');
$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "\nLast 10 loans:\n";
foreach ($loans as $loan) {
    echo "- Loan ID: {$loan['loan_id']}, Customer: {$loan['customer_id']}, Officer: {$loan['officer_id']}, Status: {$loan['status']}, Created: {$loan['created_at']}\n";
}

// Check if officers can see all loans with current query
echo "\n\nTesting officer loans query:\n";
$where = "1=1";
$params = [];
$sql = "
    SELECT l.loan_id, l.customer_id, l.officer_id, l.status, c.customer_name
    FROM loans l
    LEFT JOIN customers c ON l.customer_id = c.customer_id
    WHERE $where
    ORDER BY l.created_at DESC
    LIMIT 100
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$officer_loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Officer sees " . count($officer_loans) . " loans\n";

if (count($officer_loans) > 0) {
    echo "First 5 loans visible to officer:\n";
    foreach (array_slice($officer_loans, 0, 5) as $loan) {
        echo "- Loan {$loan['loan_id']}: Customer {$loan['customer_name']} (ID: {$loan['customer_id']}), Officer: {$loan['officer_id']}, Status: {$loan['status']}\n";
    }
}
?>
