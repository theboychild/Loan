<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

echo "=== LOAN VISIBILITY DEBUG ===\n\n";

// Check if loans table exists
try {
    $stmt = $pdo->query('SHOW TABLES LIKE "loans"');
    $table_exists = $stmt->fetch();
    echo "Loans table exists: " . ($table_exists ? "YES" : "NO") . "\n";
} catch (Exception $e) {
    echo "Error checking table: " . $e->getMessage() . "\n";
}

// Check total loans
try {
    $stmt = $pdo->query('SELECT COUNT(*) as total FROM loans');
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total loans in database: " . $result['total'] . "\n\n";

    if ($result['total'] > 0) {
        // Show all loans
        $stmt = $pdo->query('SELECT loan_id, customer_id, officer_id, status, created_at FROM loans ORDER BY created_at DESC');
        $all_loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "ALL LOANS IN SYSTEM:\n";
        foreach ($all_loans as $loan) {
            echo "  - Loan {$loan['loan_id']}: Customer {$loan['customer_id']}, Officer {$loan['officer_id']}, Status: {$loan['status']}, Created: {$loan['created_at']}\n";
        }
        
        // Test the WHERE clause that would be used in officer/loans.php
        echo "\n\nTesting officer/loans.php query (WHERE 1=1):\n";
        $stmt = $pdo->query('
            SELECT l.loan_id, l.customer_id, l.officer_id, l.status, c.customer_name, u.username as officer_name
            FROM loans l
            LEFT JOIN customers c ON l.customer_id = c.customer_id
            LEFT JOIN users u ON l.officer_id = u.user_id
            WHERE 1=1
            ORDER BY l.created_at DESC
            LIMIT 100
        ');
        $visible_loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Query returns: " . count($visible_loans) . " loans\n";
        
        if (count($visible_loans) > 0) {
            echo "\nFirst 5 loans visible:\n";
            foreach (array_slice($visible_loans, 0, 5) as $loan) {
                echo "  - Loan {$loan['loan_id']}: {$loan['customer_name']} (Cust ID: {$loan['customer_id']}), Officer: {$loan['officer_name']} (ID: {$loan['officer_id']})\n";
            }
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Check customers
echo "\n\nCustomers in database:\n";
try {
    $stmt = $pdo->query('SELECT COUNT(*) as total FROM customers');
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Total customers: " . $result['total'] . "\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Check officers
echo "\n\nOfficers in database:\n";
try {
    $stmt = $pdo->query('SELECT user_id, username, user_type FROM users WHERE user_type = "officer" ORDER BY user_id');
    $officers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Total officers: " . count($officers) . "\n";
    foreach ($officers as $officer) {
        echo "  - Officer {$officer['user_id']}: {$officer['username']}\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
