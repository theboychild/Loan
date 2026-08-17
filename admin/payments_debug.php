<?php
session_start();
require_once 'config.php';
require_once 'functions.php';
requireAdminOrOfficer();

$is_admin = isAdmin();
$user_id = $_SESSION['user_id'];

echo "<h2>Payments Dropdown Debug</h2>";
echo "<p>User: " . htmlspecialchars($_SESSION['username']) . " (ID: $user_id, Type: " . htmlspecialchars($_SESSION['user_type']) . ")</p>";
echo "<hr>";

// Check if tables exist
echo "<h3>Database Tables Check:</h3>";
$stmt = $pdo->query("SHOW TABLES LIKE 'loans'");
$loans_table = $stmt->fetch();
echo "Loans table exists: " . ($loans_table ? "YES" : "NO") . "<br>";

$stmt = $pdo->query("SHOW TABLES LIKE 'loan_schedule'");
$schedule_table = $stmt->fetch();
echo "Loan schedule table exists: " . ($schedule_table ? "YES" : "NO") . "<br>";

// Count all loans
echo "<h3>All Loans in Database:</h3>";
$stmt = $pdo->query("SELECT COUNT(*) as count FROM loans");
$result = $stmt->fetch();
echo "Total loans: " . $result['count'] . "<br>";

// Show all loans by status
echo "<h3>Loans by Status:</h3>";
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM loans GROUP BY status ORDER BY status");
$statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($statuses as $row) {
    echo "- " . htmlspecialchars($row['status']) . ": " . $row['count'] . "<br>";
}

// Test the exact query from payments.php
echo "<h3>Query Results (Status IN 'pending','approved','disbursed','active'):</h3>";
$active_loans_sql = "
    SELECT l.loan_id, l.loan_amount, c.customer_name,
           COALESCE((
               SELECT SUM(ls.total_amount - ls.paid_amount) FROM loan_schedule ls WHERE ls.loan_id = l.loan_id AND (ls.status IS NULL OR ls.status != 'paid')
           ), 0) AS remaining_balance
    FROM loans l
    LEFT JOIN customers c ON l.customer_id = c.customer_id
    WHERE l.status IN ('pending', 'approved', 'disbursed', 'active')
    ORDER BY l.loan_id DESC LIMIT 50
";

try {
    $stmt = $pdo->prepare($active_loans_sql);
    $stmt->execute();
    $active_loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Query returned: " . count($active_loans) . " loans<br>";
    
    if (count($active_loans) > 0) {
        echo "<pre>";
        foreach ($active_loans as $loan) {
            echo "Loan {$loan['loan_id']}: {$loan['customer_name']} (Amount: {$loan['loan_amount']}, Remaining: {$loan['remaining_balance']})\n";
        }
        echo "</pre>";
    } else {
        echo "No loans found with current query.<br>";
        
        // Show what loans DO exist
        echo "<h3>All Loans in System (with details):</h3>";
        $stmt = $pdo->query("SELECT l.loan_id, l.customer_id, l.officer_id, l.loan_amount, l.status, c.customer_name FROM loans l LEFT JOIN customers c ON l.customer_id = c.customer_id ORDER BY l.loan_id DESC LIMIT 20");
        $all_loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($all_loans) > 0) {
            echo "<pre>";
            foreach ($all_loans as $loan) {
                echo "Loan {$loan['loan_id']}: {$loan['customer_name']} (Status: {$loan['status']}, Amount: {$loan['loan_amount']}, Customer ID: {$loan['customer_id']}, Officer ID: {$loan['officer_id']})\n";
            }
            echo "</pre>";
        } else {
            echo "No loans exist at all.<br>";
        }
    }
} catch (PDOException $e) {
    echo "Query Error: " . htmlspecialchars($e->getMessage()) . "<br>";
}

// Check if customers exist
echo "<h3>Customers Check:</h3>";
$stmt = $pdo->query("SELECT COUNT(*) as count FROM customers");
$result = $stmt->fetch();
echo "Total customers: " . $result['count'] . "<br>";

// Check loan schedule table
if ($schedule_table) {
    echo "<h3>Loan Schedule Entries:</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM loan_schedule");
    $result = $stmt->fetch();
    echo "Total schedule entries: " . $result['count'] . "<br>";
}
?>
