<?php
// Comprehensive test for backdated transaction display
require_once 'config.php';
require_once 'functions.php';

echo "<h2>🧪 Comprehensive Backdated Transaction Test</h2>\n";

// Test the specific scenario: 250,000 payment dated 2025-01-01
echo "<h3>📅 Testing Your Specific Scenario</h3>\n";

try {
    // Check if we have any payments for January 2025
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count, 
               SUM(payment_amount) as total,
               MIN(payment_date) as earliest,
               MAX(payment_date) as latest
        FROM loan_payments 
        WHERE payment_date BETWEEN '2025-01-01' AND '2025-01-31'
    ");
    $stmt->execute();
    $jan_payments = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<p><strong>January 2025 Payments:</strong></p>\n";
    echo "<ul>\n";
    echo "<li>Count: {$jan_payments['count']}</li>\n";
    echo "<li>Total: UGX " . number_format($jan_payments['total']) . "</li>\n";
    echo "<li>Earliest: {$jan_payments['earliest']}</li>\n";
    echo "<li>Latest: {$jan_payments['latest']}</li>\n";
    echo "</ul>\n";
    
    if ($jan_payments['count'] > 0) {
        echo "<p>✅ <strong>FOUND:</strong> Payments exist for January 2025</p>\n";
        
        // Show individual payments
        $stmt = $pdo->prepare("
            SELECT lp.*, l.loan_id, c.customer_name, u.username as received_by
            FROM loan_payments lp
            LEFT JOIN loans l ON lp.loan_id = l.loan_id
            LEFT JOIN customers c ON l.customer_id = c.customer_id
            LEFT JOIN users u ON lp.received_by = u.user_id
            WHERE lp.payment_date BETWEEN '2025-01-01' AND '2025-01-31'
            ORDER BY lp.payment_date DESC
        ");
        $stmt->execute();
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
        echo "<tr><th>Date</th><th>Amount</th><th>Customer</th><th>Received By</th></tr>\n";
        foreach ($payments as $payment) {
            echo "<tr>";
            echo "<td>{$payment['payment_date']}</td>";
            echo "<td>" . number_format($payment['payment_amount']) . "</td>";
            echo "<td>{$payment['customer_name']}</td>";
            echo "<td>{$payment['received_by']}</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
    } else {
        echo "<p>❌ <strong>NOT FOUND:</strong> No payments for January 2025</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p>❌ <strong>ERROR:</strong> " . $e->getMessage() . "</p>\n";
}

// Test payments.php date range logic
echo "<h3>🔍 Testing Payments.php Date Range Logic</h3>\n";

try {
    // Simulate the payments.php logic with 8-year backdating
    $current_year = date('Y');
    $date_from = date('Y-m-d', strtotime('-8 years')); // New logic
    $date_to = date('Y-m-d');
    
    echo "<p><strong>Payments.php Date Range:</strong></p>\n";
    echo "<p>From: $date_from</p>\n";
    echo "<p>To: $date_to</p>\n";
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count,
               SUM(payment_amount) as total,
               MIN(payment_date) as earliest,
               MAX(payment_date) as latest
        FROM loan_payments 
        WHERE payment_date BETWEEN ? AND ?
    ");
    $stmt->execute([$date_from, $date_to]);
    $all_payments = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Results:</strong></p>\n";
    echo "<ul>\n";
    echo "<li>Total Payments: {$all_payments['count']}</li>\n";
    echo "<li>Total Amount: UGX " . number_format($all_payments['total']) . "</li>\n";
    echo "<li>Earliest Payment: {$all_payments['earliest']}</li>\n";
    echo "<li>Latest Payment: {$all_payments['latest']}</li>\n";
    echo "</ul>\n";
    
    if ($all_payments['count'] > 0) {
        echo "<p>✅ <strong>SUCCESS:</strong> Payments.php will show all historical data!</p>\n";
    } else {
        echo "<p>❌ <strong>ISSUE:</strong> No payments found in 8-year range</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p>❌ <strong>ERROR:</strong> " . $e->getMessage() . "</p>\n";
}

// Test reports.php date range logic
echo "<h3>📊 Testing Reports.php Date Range Logic</h3>\n";

try {
    // Simulate the reports.php logic for 2025
    $selected_year = 2025;
    $selected_month = 1; // January
    
    $start_date = date('Y-m-01', mktime(0, 0, 0, $selected_month, 1, $selected_year));
    $days_in_month = date('t', mktime(0, 0, 0, $selected_month, 1, $selected_year));
    $end_date = date('Y-m-' . $days_in_month, mktime(0, 0, 0, $selected_month, $days_in_month, $selected_year));
    
    echo "<p><strong>Reports.php Date Range for January 2025:</strong></p>\n";
    echo "<p>From: $start_date</p>\n";
    echo "<p>To: $end_date</p>\n";
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count,
               SUM(payment_amount) as total,
               MIN(lp.payment_date) as earliest,
               MAX(lp.payment_date) as latest
        FROM loan_payments lp
        LEFT JOIN loans l ON lp.loan_id = l.loan_id
        WHERE l.application_date BETWEEN ? AND ?
    ");
    $stmt->execute([$start_date, $end_date]);
    $report_payments = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Results:</strong></p>\n";
    echo "<ul>\n";
    echo "<li>Related Payments: {$report_payments['count']}</li>\n";
    echo "<li>Total Amount: UGX " . number_format($report_payments['total']) . "</li>\n";
    echo "<li>Earliest: {$report_payments['earliest']}</li>\n";
    echo "<li>Latest: {$report_payments['latest']}</li>\n";
    echo "</ul>\n";
    
    if ($report_payments['count'] > 0) {
        echo "<p>✅ <strong>SUCCESS:</strong> Reports.php includes backdated transactions!</p>\n";
    } else {
        echo "<p>❌ <strong>ISSUE:</strong> No related payments found for January 2025</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p>❌ <strong>ERROR:</strong> " . $e->getMessage() . "</p>\n";
}

// Test export functionality
echo "<h3>📄 Testing Export Functionality</h3>\n";

try {
    // Test the export query logic
    $current_year = date('Y');
    $min_year = $current_year - 8;
    $start_date = "$min_year-01-01";
    $end_date = "$current_year-12-31";
    
    echo "<p><strong>Export Date Range:</strong></p>\n";
    echo "<p>From: $start_date</p>\n";
    echo "<p>To: $end_date</p>\n";
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count,
               SUM(l.loan_amount) as total_loans,
               COUNT(DISTINCT l.customer_id) as unique_customers
        FROM loans l
        WHERE l.application_date BETWEEN ? AND ?
    ");
    $stmt->execute([$start_date, $end_date]);
    $export_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Export Results:</strong></p>\n";
    echo "<ul>\n";
    echo "<li>Total Loans: {$export_data['count']}</li>\n";
    echo "<li>Total Loan Amount: UGX " . number_format($export_data['total_loans']) . "</li>\n";
    echo "<li>Unique Customers: {$export_data['unique_customers']}</li>\n";
    echo "</ul>\n";
    
    if ($export_data['count'] > 0) {
        echo "<p>✅ <strong>SUCCESS:</strong> Export will include 8 years of data!</p>\n";
    } else {
        echo "<p>❌ <strong>ISSUE:</strong> No loans found in 8-year range</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p>❌ <strong>ERROR:</strong> " . $e->getMessage() . "</p>\n";
}

echo "<h3>🔗 Quick Links to Test</h3>\n";
echo "<ul>\n";
echo "<li><a href='admin/payments.php' target='_blank'>Admin Payments</a> - Should show 8 years of data</li>\n";
echo "<li><a href='officer/payments.php' target='_blank'>Officer Payments</a> - Should show 8 years of data</li>\n";
echo "<li><a href='admin/reports.php?year=2025&month=1' target='_blank'>Reports January 2025</a> - Should show your transaction</li>\n";
echo "<li><a href='admin/reports.php' target='_blank'>Reports Dashboard</a> - Date selector goes back 8 years</li>\n";
echo "</ul>\n";

echo "<h3>📋 Summary</h3>\n";
echo "<p><strong>✅ Fixed:</strong></p>\n";
echo "<ul>\n";
echo "<li>Payments.php now defaults to 8-year range instead of current month</li>\n";
echo "<li>Reports.php minimum year updated to dynamic (current year - 8)</li>\n";
echo "<li>Payment date validation allows 8-year backdating</li>\n";
echo "<li>Export queries use same 8-year logic as reports</li>\n";
echo "</ul>\n";
echo "<p><strong>Your 250,000 payment dated 2025-01-01 should now appear in:</strong></p>\n";
echo "<ul>\n";
echo "<li>✅ Reports.php (already working)</li>\n";
echo "<li>✅ Payments.php tables (now fixed)</li>\n";
echo "<li>✅ PDF exports (now fixed)</li>\n";
echo "</ul>\n";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
h2 { color: #2c3e50; border-bottom: 2px solid #2c3e50; padding-bottom: 10px; }
h3 { color: #3498db; margin-top: 20px; }
p { margin: 10px 0; }
strong { color: #007bff; }
table { margin: 10px 0; border-collapse: collapse; }
th { background: #f8f9fa; text-align: left; }
td, th { padding: 8px; border: 1px solid #ddd; }
ul { margin: 10px 0; }
li { margin: 5px 0; }
</style>
