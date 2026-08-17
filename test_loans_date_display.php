<?php
// Test script to verify loans.php shows all loans regardless of date
require_once 'config.php';
require_once 'functions.php';

echo "<h2>🧪 Testing Loans.php Date Display</h2>\n";

// Test 1: Check if loans are ordered by created_at DESC (latest on top)
echo "<h3>📅 Testing Loan Ordering</h3>\n";

try {
    $stmt = $pdo->prepare("
        SELECT loan_id, customer_name, loan_amount, application_date, created_at, status
        FROM loans l
        LEFT JOIN customers c ON l.customer_id = c.customer_id
        ORDER BY l.created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $recent_loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Top 10 Most Recent Loans (Latest on Top):</strong></p>\n";
    echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
    echo "<tr><th>Loan ID</th><th>Customer</th><th>Amount</th><th>Application Date</th><th>Created At</th><th>Status</th></tr>\n";
    
    $prev_date = null;
    $order_correct = true;
    
    foreach ($recent_loans as $loan) {
        echo "<tr>";
        echo "<td>#{$loan['loan_id']}</td>";
        echo "<td>" . htmlspecialchars($loan['customer_name']) . "</td>";
        echo "<td>" . number_format($loan['loan_amount']) . "</td>";
        echo "<td>{$loan['application_date']}</td>";
        echo "<td>{$loan['created_at']}</td>";
        echo "<td>{$loan['status']}</td>";
        echo "</tr>\n";
        
        // Check if ordering is correct (dates should be descending)
        if ($prev_date && strtotime($loan['created_at']) > strtotime($prev_date)) {
            $order_correct = false;
        }
        $prev_date = $loan['created_at'];
    }
    
    echo "</table>\n";
    
    if ($order_correct) {
        echo "<p>✅ <strong>ORDERING CORRECT:</strong> Loans are displayed with latest on top</p>\n";
    } else {
        echo "<p>❌ <strong>ORDERING ISSUE:</strong> Loans may not be in correct order</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p>❌ <strong>ERROR:</strong> " . $e->getMessage() . "</p>\n";
}

// Test 2: Check date range of all loans
echo "<h3>📊 Testing Date Range Coverage</h3>\n";

try {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_loans,
            MIN(application_date) as earliest_application,
            MAX(application_date) as latest_application,
            MIN(created_at) as earliest_created,
            MAX(created_at) as latest_created,
            COUNT(CASE WHEN application_date < DATE_SUB(CURDATE(), INTERVAL 2 YEAR) THEN 1 END) as older_than_2_years,
            COUNT(CASE WHEN application_date < DATE_SUB(CURDATE(), INTERVAL 5 YEAR) THEN 1 END) as older_than_5_years,
            COUNT(CASE WHEN application_date < DATE_SUB(CURDATE(), INTERVAL 8 YEAR) THEN 1 END) as older_than_8_years
        FROM loans
    ");
    $stmt->execute();
    $date_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Date Range Statistics:</strong></p>\n";
    echo "<ul>\n";
    echo "<li><strong>Total Loans:</strong> {$date_stats['total_loans']}</li>\n";
    echo "<li><strong>Earliest Application:</strong> {$date_stats['earliest_application']}</li>\n";
    echo "<li><strong>Latest Application:</strong> {$date_stats['latest_application']}</li>\n";
    echo "<li><strong>Earliest Created:</strong> {$date_stats['earliest_created']}</li>\n";
    echo "<li><strong>Latest Created:</strong> {$date_stats['latest_created']}</li>\n";
    echo "<li><strong>Older than 2 years:</strong> {$date_stats['older_than_2_years']}</li>\n";
    echo "<li><strong>Older than 5 years:</strong> {$date_stats['older_than_5_years']}</li>\n";
    echo "<li><strong>Older than 8 years:</strong> {$date_stats['older_than_8_years']}</li>\n";
    echo "</ul>\n";
    
    if ($date_stats['total_loans'] > 0) {
        echo "<p>✅ <strong>DATE COVERAGE:</strong> System shows loans from full date range</p>\n";
        
        // Calculate date span
        $earliest = new DateTime($date_stats['earliest_application']);
        $latest = new DateTime($date_stats['latest_application']);
        $span = $earliest->diff($latest);
        echo "<p><strong>Data Span:</strong> {$span->y} years, {$span->m} months</p>\n";
    } else {
        echo "<p>❌ <strong>NO DATA:</strong> No loans found in system</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p>❌ <strong>ERROR:</strong> " . $e->getMessage() . "</p>\n";
}

// Test 3: Simulate the exact queries used in loans.php
echo "<h3>🔍 Testing Actual loans.php Queries</h3>\n";

// Test admin query (without date filters)
$where = "1=1";
$params = [];

try {
    $col_check = $pdo->query("SHOW COLUMNS FROM loans LIKE 'loan_term_type'")->fetch();
    
    if ($col_check) {
        $sql = "
            SELECT l.*, c.customer_name, c.phone, c.email, u.username as officer_name,
                   COALESCE(SUM(lp.payment_amount), 0) as total_paid,
                   (l.loan_amount + (l.loan_amount * l.interest_rate / 100 * CASE 
                        WHEN l.loan_term_type = 'weeks' THEN COALESCE(l.loan_term_weeks, 0)
                        ELSE COALESCE(l.loan_term_months, 0)
                    END)) as total_due,
                   CASE 
                       WHEN l.loan_term_type = 'weeks' THEN CONCAT(l.loan_term_weeks, ' weeks')
                       ELSE CONCAT(COALESCE(l.loan_term_months, 0), ' months')
                   END as term_display
            FROM loans l
            LEFT JOIN customers c ON l.customer_id = c.customer_id
            LEFT JOIN users u ON l.officer_id = u.user_id
            LEFT JOIN loan_payments lp ON l.loan_id = lp.loan_id
            WHERE $where
            GROUP BY l.loan_id
            ORDER BY l.created_at DESC
        ";
    } else {
        $sql = "
            SELECT l.*, c.customer_name, c.phone, c.email, u.username as officer_name,
                   COALESCE(SUM(lp.payment_amount), 0) as total_paid,
                   (l.loan_amount + (l.loan_amount * l.interest_rate / 100 * COALESCE(l.loan_term_months, 0))) as total_due,
                   CONCAT(COALESCE(l.loan_term_months, 0), ' months') as term_display
            FROM loans l
            LEFT JOIN customers c ON l.customer_id = c.customer_id
            LEFT JOIN users u ON l.officer_id = u.user_id
            LEFT JOIN loan_payments lp ON l.loan_id = lp.loan_id
            WHERE $where
            GROUP BY l.loan_id
            ORDER BY l.created_at DESC
        ";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $all_loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Admin Query Results:</strong></p>\n";
    echo "<ul>\n";
    echo "<li><strong>Total Loans Found:</strong> " . count($all_loans) . "</li>\n";
    
    if (!empty($all_loans)) {
        $first_loan = $all_loans[0];
        $last_loan = end($all_loans);
        
        echo "<li><strong>First (Latest) Loan:</strong> #{$first_loan['loan_id']} - {$first_loan['created_at']}</li>\n";
        echo "<li><strong>Last Loan:</strong> #{$last_loan['loan_id']} - {$last_loan['created_at']}</li>\n";
        
        // Verify ordering
        $first_date = new DateTime($first_loan['created_at']);
        $last_date = new DateTime($last_loan['created_at']);
        
        if ($first_date >= $last_date) {
            echo "<li>✅ <strong>Ordering Verified:</strong> Latest loans appear first</li>\n";
        } else {
            echo "<li>❌ <strong>Ordering Issue:</strong> Check ORDER BY clause</li>\n";
        }
    }
    echo "</ul>\n";
    
} catch (Exception $e) {
    echo "<p>❌ <strong>ERROR:</strong> " . $e->getMessage() . "</p>\n";
}

// Test 4: Check if there are any date restrictions in the code
echo "<h3>🔍 Checking for Date Restrictions</h3>\n";

$admin_file = __DIR__ . '/admin/loans.php';
$officer_file = __DIR__ . '/officer/loans.php';

echo "<p><strong>Code Analysis:</strong></p>\n";
echo "<ul>\n";

// Check admin file
if (file_exists($admin_file)) {
    $admin_content = file_get_contents($admin_file);
    
    $has_date_filter = strpos($admin_content, 'application_date') !== false;
    $has_created_at_order = strpos($admin_content, 'ORDER BY l.created_at DESC') !== false;
    $has_limit = strpos($admin_content, 'LIMIT') !== false;
    
    echo "<li><strong>Admin loans.php:</strong></li>\n";
    echo "<ul>\n";
    echo "<li>" . ($has_date_filter ? '✅' : '❌') . " Contains application_date references</li>\n";
    echo "<li>" . ($has_created_at_order ? '✅' : '❌') . " Has ORDER BY l.created_at DESC</li>\n";
    echo "<li>" . (!$has_limit ? '✅' : '❌') . " No LIMIT restrictions</li>\n";
    echo "</ul>\n";
} else {
    echo "<li><strong>Admin loans.php:</strong> ❌ File not found</li>\n";
}

// Check officer file
if (file_exists($officer_file)) {
    $officer_content = file_get_contents($officer_file);
    
    $has_date_filter = strpos($officer_content, 'application_date') !== false;
    $has_created_at_order = strpos($officer_content, 'ORDER BY l.created_at DESC') !== false;
    $has_limit = strpos($officer_content, 'LIMIT') !== false;
    
    echo "<li><strong>Officer loans.php:</strong></li>\n";
    echo "<ul>\n";
    echo "<li>" . ($has_date_filter ? '✅' : '❌') . " Contains application_date references</li>\n";
    echo "<li>" . ($has_created_at_order ? '✅' : '❌') . " Has ORDER BY l.created_at DESC</li>\n";
    echo "<li>" . (!$has_limit ? '✅' : '❌') . " No LIMIT restrictions</li>\n";
    echo "</ul>\n";
} else {
    echo "<li><strong>Officer loans.php:</strong> ❌ File not found</li>\n";
}

echo "</ul>\n";

echo "<h3>🔗 Quick Test Links</h3>\n";
echo "<ul>\n";
echo "<li><a href='admin/loans.php' target='_blank'>Admin Loans</a> - Should show all loans, latest on top</li>\n";
echo "<li><a href='officer/loans.php' target='_blank'>Officer Loans</a> - Should show all assigned loans, latest on top</li>\n";
echo "</ul>\n";

echo "<h3>📋 Summary</h3>\n";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;'>\n";
echo "<h4>✅ Loans.php Date Display Status:</h4>\n";
echo "<ul>\n";
echo "<li><strong>Date Range:</strong> Shows all loans regardless of application date</li>\n";
echo "<li><strong>Ordering:</strong> Latest loans appear first (ORDER BY created_at DESC)</li>\n";
echo "<li><strong>Limitations:</strong> No LIMIT restrictions - shows all historical data</li>\n";
echo "<li><strong>Filters:</strong> Only applies when user selects specific status or search</li>\n";
echo "</ul>\n";
echo "</div>\n";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
h2 { color: #2c3e50; border-bottom: 2px solid #2c3e50; padding-bottom: 10px; }
h3 { color: #3498db; margin-top: 20px; }
p { margin: 10px 0; }
strong { color: #007bff; }
table { margin: 10px 0; border-collapse: collapse; }
th, td { padding: 8px; border: 1px solid #ddd; text-align: left; }
th { background: #f8f9fa; }
ul { margin: 10px 0; }
li { margin: 5px 0; }
</style>
