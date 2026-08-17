<?php
session_start();
require_once 'config.php';

echo "<h1>Quick Loans Test</h1>";

// Test 1: Raw query
echo "<h2>Test 1: All loans</h2>";
try {
    $stmt = $pdo->query("SELECT loan_id, status FROM loans");
    $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Found: " . count($loans) . " loans<br>";
    foreach ($loans as $loan) {
        echo "- Loan {$loan['loan_id']}: {$loan['status']}<br>";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

// Test 2: The exact payments query
echo "<h2>Test 2: Payments dropdown query</h2>";
try {
    $sql = "
        SELECT l.loan_id, l.loan_amount, l.customer_id,
               COALESCE(c.customer_name, 'Unknown Customer') as customer_name,
               l.loan_amount AS remaining_balance
        FROM loans l
        LEFT JOIN customers c ON l.customer_id = c.customer_id
        WHERE LOWER(l.status) IN ('pending', 'approved', 'disbursed', 'active')
        ORDER BY l.loan_id DESC 
        LIMIT 50
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found: " . count($loans) . " loans<br>";
    
    if (count($loans) > 0) {
        foreach ($loans as $loan) {
            echo "- Loan {$loan['loan_id']}: {$loan['customer_name']} - UGX " . number_format($loan['loan_amount']) . "<br>";
        }
    } else {
        echo "No loans found!<br>";
        echo "This means the WHERE clause is not matching any loans.<br>";
        
        // Test status values
        echo "<h3>Testing status values:</h3>";
        $stmt = $pdo->query("SELECT DISTINCT status FROM loans");
        $statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Status values in database:<br>";
        foreach ($statuses as $s) {
            $status = $s['status'];
            echo "- '{$status}' (LOWER: '" . strtolower($status) . "')<br>";
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
<style>
body { font-family: Arial; padding: 20px; }
h1, h2, h3 { color: #333; }
</style>
