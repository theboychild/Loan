<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

// Skip permission check for debugging
// requireAdmin();

echo "<h1>Direct Database Test & Fix</h1>";

try {
    // 1. Check tables
    echo "<h2>1. Checking Tables...</h2>";
    
    // loans table
    $stmt = $pdo->query("SHOW TABLES LIKE 'loans'");
    $loans_exists = $stmt->fetch();
    echo "Loans table: " . ($loans_exists ? "✓ EXISTS" : "✗ MISSING") . "<br>";
    
    // customers table
    $stmt = $pdo->query("SHOW TABLES LIKE 'customers'");
    $customers_exists = $stmt->fetch();
    echo "Customers table: " . ($customers_exists ? "✓ EXISTS" : "✗ MISSING") . "<br>";
    
    if (!$loans_exists || !$customers_exists) {
        die("Tables missing! Please import schema first.");
    }
    
    // 2. Count data
    echo "<h2>2. Counting Current Data...</h2>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM customers");
    $customer_count = $stmt->fetch()['count'];
    echo "Customers: $customer_count<br>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM loans");
    $loan_count = $stmt->fetch()['count'];
    echo "Loans: $loan_count<br>";
    
    // 3. If no customers, create test customer
    echo "<h2>3. Creating Test Data...</h2>";
    
    if ($customer_count == 0) {
        $stmt = $pdo->prepare("
            INSERT INTO customers (customer_name, phone, email, address, gender, date_of_birth, occupation, monthly_income)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            'John Doe',
            '0700000111',
            'john@example.com',
            '123 Main Street',
            'male',
            '1990-01-15',
            'Business Owner',
            5000000
        ]);
        $customer_id = $pdo->lastInsertId();
        echo "✓ Created test customer ID: $customer_id<br>";
    } else {
        $stmt = $pdo->query("SELECT customer_id FROM customers LIMIT 1");
        $customer_id = $stmt->fetch()['customer_id'];
        echo "Using existing customer ID: $customer_id<br>";
    }
    
    // 4. Create test loans (one of each status)
    echo "Creating test loans...<br>";
    
    $statuses = ['pending', 'approved', 'disbursed', 'active'];
    $amount_base = 2000000;
    
    foreach ($statuses as $idx => $status) {
        // Check if already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM loans WHERE customer_id = ? AND status = ?");
        $stmt->execute([$customer_id, $status]);
        
        if ($stmt->fetch()['count'] == 0) {
            $stmt = $pdo->prepare("
                INSERT INTO loans (customer_id, officer_id, loan_amount, interest_rate, loan_term_months, purpose, application_date, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $customer_id,
                1, // Admin
                $amount_base + ($idx * 500000),
                10,
                12,
                'Test Loan - ' . $status,
                date('Y-m-d'),
                $status
            ]);
            $loan_id = $pdo->lastInsertId();
            echo "✓ Created $status loan ID: $loan_id<br>";
        } else {
            echo "✓ $status loan already exists<br>";
        }
    }
    
    // 5. Verify loans
    echo "<h2>4. Verifying Results...</h2>";
    
    $stmt = $pdo->query("
        SELECT l.loan_id, l.status, l.loan_amount, c.customer_name
        FROM loans l
        LEFT JOIN customers c ON l.customer_id = c.customer_id
        WHERE l.status IN ('pending', 'approved', 'disbursed', 'active')
        ORDER BY l.loan_id DESC
    ");
    $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Loans visible in payments dropdown: " . count($loans) . "<br>";
    
    if (count($loans) > 0) {
        echo "<ul>";
        foreach ($loans as $loan) {
            echo "<li>Loan {$loan['loan_id']}: {$loan['customer_name']} ({$loan['status']}) - UGX " . number_format($loan['loan_amount']) . "</li>";
        }
        echo "</ul>";
    }
    
    echo "<h2>✓ Complete!</h2>";
    echo "<p><a href='admin/payments.php'>Go to Payments Page →</a></p>";
    
} catch (PDOException $e) {
    echo "<h2>✗ Error</h2>";
    echo "Database Error: " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "This usually means the database schema hasn't been imported yet.";
}
?>
<style>
body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
h1 { color: #333; }
h2 { color: #666; margin-top: 30px; }
ul { margin: 10px 0; }
a { color: #007bff; text-decoration: none; }
a:hover { text-decoration: underline; }
pre { background: white; padding: 10px; border-radius: 4px; }
</style>
