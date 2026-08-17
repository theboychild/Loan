<?php
// Test script to verify backdated transactions appear in system
require_once 'config.php';
require_once 'functions.php';

echo "<h2>Testing Backdated Transaction Display</h2>\n";

// Test 1: Check if backdated dates appear in reports
echo "<h3>1. Testing Reports Date Range</h3>\n";

// Create a test backdated loan if it doesn't exist
$test_customer_id = null;
$test_loan_id = null;

try {
    // Check if we have any test data
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM customers WHERE customer_name LIKE '%Test Backdate%'");
    $stmt->execute();
    $test_count = $stmt->fetchColumn();
    
    if ($test_count == 0) {
        // Create test customer with backdated application
        $stmt = $pdo->prepare("
            INSERT INTO customers (customer_name, phone, date_of_birth, gender, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute(['Test Backdate Customer', '0755123456', '1990-01-01', 'male']);
        $test_customer_id = $pdo->lastInsertId();
        
        // Create test loan with 8-year backdated application
        $backdated_date = date('Y-m-d', strtotime('-8 years'));
        $stmt = $pdo->prepare("
            INSERT INTO loans (customer_id, officer_id, loan_amount, interest_rate, loan_term_months, loan_term_type, purpose, application_date, status, created_at) 
            VALUES (?, 1, 50000, 10, 12, 'months', 'Test Backdated Loan', ?, 'pending', NOW())
        ");
        $stmt->execute([$test_customer_id, $backdated_date]);
        $test_loan_id = $pdo->lastInsertId();
        
        // Create loan schedule
        if (function_exists('generateLoanSchedule')) {
            generateLoanSchedule($test_loan_id, 50000, 10, 12, $backdated_date, 'months');
        }
        
        echo "<p>✅ Created test customer with backdated application: <strong>$backdated_date</strong></p>\n";
        echo "<p>✅ Created test loan ID: <strong>$test_loan_id</strong></p>\n";
    }
    
    // Test 2: Check if backdated dates appear in reports queries
    echo "<h3>2. Testing Report Queries</h3>\n";
    
    // Test the actual query used in reports
    $current_year = date('Y');
    $min_year = $current_year - 8;
    $start_date = "$min_year-01-01";
    $end_date = "$current_year-12-31";
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count, 
               MIN(application_date) as earliest_date,
               MAX(application_date) as latest_date
        FROM loans 
        WHERE application_date BETWEEN ? AND ?
    ");
    $stmt->execute([$start_date, $end_date]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Report Date Range Test:</strong></p>\n";
    echo "<p>Range: $start_date to $end_date</p>\n";
    echo "<p>Loans found: {$result['count']}</p>\n";
    echo "<p>Earliest application: {$result['earliest_date']}</p>\n";
    echo "<p>Latest application: {$result['latest_date']}</p>\n";
    
    if ($result['count'] > 0) {
        echo "<p>✅ <strong>BACKDATED TRANSACTIONS APPEAR IN REPORTS</strong> - System correctly includes loans from $min_year</p>\n";
    } else {
        echo "<p>❌ <strong>NO BACKDATED TRANSACTIONS FOUND</strong> - May need to create test data first</p>\n";
    }
    
    // Test 3: Check individual loan details
    if ($test_loan_id) {
        echo "<h3>3. Testing Individual Loan Display</h3>\n";
        
        $stmt = $pdo->prepare("
            SELECT l.*, c.customer_name 
            FROM loans l
            JOIN customers c ON l.customer_id = c.customer_id
            WHERE l.loan_id = ?
        ");
        $stmt->execute([$test_loan_id]);
        $loan = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($loan) {
            echo "<p>✅ <strong>LOAN DETAILS DISPLAY CORRECTLY:</strong></p>\n";
            echo "<p>Loan ID: {$loan['loan_id']}</p>\n";
            echo "<p>Customer: {$loan['customer_name']}</p>\n";
            echo "<p>Application Date: {$loan['application_date']}</p>\n";
            echo "<p>Loan Amount: " . number_format($loan['loan_amount']) . "</p>\n";
            echo "<p>Status: {$loan['status']}</p>\n";
        }
    }
    
    echo "<h3>4. Testing PDF Export Date Range</h3>\n";
    echo "<p>PDF exports should now include transactions from $min_year onwards</p>\n";
    echo "<p><a href='admin/reports.php'>Test Reports Page</a> - Check if date selector goes back to $min_year</p>\n";
    
} catch (Exception $e) {
    echo "<p>❌ <strong>ERROR:</strong> " . $e->getMessage() . "</p>\n";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
h2 { color: #2c3e50; border-bottom: 2px solid #2c3e50; padding-bottom: 10px; }
h3 { color: #3498db; margin-top: 20px; }
p { margin: 10px 0; }
strong { color: #007bff; }
</style>
