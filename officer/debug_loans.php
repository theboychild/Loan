<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';
requireOfficer();

$officer_id = $_SESSION['user_id'];
$officer_name = $_SESSION['username'];

echo "<h1>Officer Loans Debug - $officer_name (ID: $officer_id)</h1>";
echo "<pre>";

try {
    // Test 1: Count all loans in system
    $stmt = $pdo->query('SELECT COUNT(*) as total FROM loans');
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "1. Total loans in system: " . $result['total'] . "\n\n";
    
    // Test 2: Check the actual query used in officer/loans.php
    $where = "1=1";
    $params = [];
    $sql = "
        SELECT l.loan_id, l.customer_id, l.officer_id, l.status, c.customer_name, u.username as officer_name
        FROM loans l
        LEFT JOIN customers c ON l.customer_id = c.customer_id
        LEFT JOIN users u ON l.officer_id = u.user_id
        WHERE $where
        ORDER BY l.created_at DESC
        LIMIT 100
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $officer_loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "2. Officer query returns: " . count($officer_loans) . " loans\n";
    echo "   Query: SELECT ... WHERE $where\n\n";
    
    if (count($officer_loans) > 0) {
        echo "3. First 5 loans visible to officer:\n";
        foreach (array_slice($officer_loans, 0, 5) as $idx => $loan) {
            echo "   " . ($idx+1) . ". Loan {$loan['loan_id']}: Customer {$loan['customer_name']} (ID {$loan['customer_id']}), Officer {$loan['officer_name']} (ID {$loan['officer_id']}), Status: {$loan['status']}\n";
        }
    } else {
        echo "3. No loans found. Possible reasons:\n";
        
        // Check if loans table exists
        $stmt = $pdo->query('SHOW TABLES LIKE "loans"');
        $loans_table = $stmt->fetch();
        echo "   - Loans table exists: " . ($loans_table ? "YES" : "NO") . "\n";
        
        // Check if customers table has data
        $stmt = $pdo->query('SELECT COUNT(*) as total FROM customers');
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "   - Customers in system: " . $result['total'] . "\n";
        
        // Check if officers exist
        $stmt = $pdo->query('SELECT COUNT(*) as total FROM users WHERE user_type = "officer"');
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "   - Officers in system: " . $result['total'] . "\n";
    }
    
    // Test 3: Show all officers
    echo "\n4. All officers in system:\n";
    $stmt = $pdo->query('SELECT user_id, username FROM users WHERE user_type = "officer" ORDER BY user_id');
    $officers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($officers) > 0) {
        foreach ($officers as $off) {
            echo "   - Officer {$off['user_id']}: {$off['username']}\n";
        }
    } else {
        echo "   - No officers found\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}

echo "</pre>";
echo "<hr>";
echo "<a href='loans.php'>Back to loans</a>";
?>
