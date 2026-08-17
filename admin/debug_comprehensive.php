<?php
session_start();
require_once 'config.php';
require_once 'functions.php';
requireAdminOrOfficer();

echo "<h2>Comprehensive System Debug</h2>";

// 1. Check tables
echo "<h3>1. Database Tables:</h3>";
$tables_to_check = ['users', 'customers', 'loans', 'loan_schedule', 'loan_payments'];
foreach ($tables_to_check as $table) {
    $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
    $exists = $stmt->fetch() ? "✓ EXISTS" : "✗ MISSING";
    echo "- $table: $exists<br>";
}

// 2. Count records in each table
echo "<h3>2. Record Counts:</h3>";
foreach ($tables_to_check as $table) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM `$table`");
        $result = $stmt->fetch();
        echo "- $table: " . $result['count'] . " records<br>";
    } catch (Exception $e) {
        echo "- $table: ERROR - " . $e->getMessage() . "<br>";
    }
}

// 3. Sample data
echo "<h3>3. Sample Data:</h3>";

echo "<h4>Loans (all):</h4>";
$stmt = $pdo->query("SELECT l.loan_id, l.customer_id, l.status, l.loan_amount, c.customer_name FROM loans l LEFT JOIN customers c ON l.customer_id = c.customer_id ORDER BY l.loan_id DESC LIMIT 10");
$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (count($loans) > 0) {
    echo "<pre>";
    foreach ($loans as $loan) {
        echo "ID: {$loan['loan_id']}, Customer: {$loan['customer_name']} (Cust ID: {$loan['customer_id']}), Status: {$loan['status']}, Amount: {$loan['loan_amount']}\n";
    }
    echo "</pre>";
} else {
    echo "No loans found<br>";
}

echo "<h4>Customers (first 10):</h4>";
$stmt = $pdo->query("SELECT customer_id, customer_name, phone FROM customers LIMIT 10");
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (count($customers) > 0) {
    echo "<pre>";
    foreach ($customers as $cust) {
        echo "ID: {$cust['customer_id']}, Name: {$cust['customer_name']}, Phone: {$cust['phone']}\n";
    }
    echo "</pre>";
} else {
    echo "No customers found<br>";
}

// 4. Test the actual query
echo "<h3>4. Test Payments Query:</h3>";
$query = "
    SELECT l.loan_id, l.loan_amount, l.customer_id,
           COALESCE(c.customer_name, 'Unknown Customer') as customer_name,
           l.loan_amount AS remaining_balance
    FROM loans l
    LEFT JOIN customers c ON l.customer_id = c.customer_id
    WHERE l.status IN ('pending', 'approved', 'disbursed', 'active')
    ORDER BY l.loan_id DESC 
    LIMIT 50
";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Query returned: " . count($results) . " records<br>";
    
    if (count($results) > 0) {
        echo "<pre>";
        foreach ($results as $row) {
            echo "Loan {$row['loan_id']}: {$row['customer_name']} - {$row['loan_amount']}\n";
        }
        echo "</pre>";
    }
} catch (PDOException $e) {
    echo "Query error: " . htmlspecialchars($e->getMessage()) . "<br>";
}

// 5. Check loan statuses
echo "<h3>5. Loans by Status:</h3>";
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM loans GROUP BY status ORDER BY status");
$statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (count($statuses) > 0) {
    echo "<pre>";
    foreach ($statuses as $s) {
        echo $s['status'] . ": " . $s['count'] . "\n";
    }
    echo "</pre>";
} else {
    echo "No loans at all<br>";
}
?>
<style>
body { font-family: Arial; padding: 20px; background: #f5f5f5; }
h2, h3, h4 { color: #333; }
pre { background: #fff; padding: 10px; border: 1px solid #ddd; overflow-x: auto; }
</style>
