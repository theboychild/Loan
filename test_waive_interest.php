<?php
// Test script for waive interest functionality
require_once 'config.php';
require_once 'functions.php';

echo "<h2>🧪 Waive Interest Feature Test</h2>\n";

// Test 1: Check if we have any overdue loans
echo "<h3>📅 Testing Overdue Loan Detection</h3>\n";

try {
    $stmt = $pdo->prepare("
        SELECT l.*, c.customer_name
        FROM loans l
        LEFT JOIN customers c ON l.customer_id = c.customer_id
        WHERE l.status = 'overdue'
        ORDER BY l.created_at DESC
        LIMIT 5
    ");
    $stmt->execute();
    $overdue_loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Found " . count($overdue_loans) . " overdue loans:</strong></p>\n";
    
    if (!empty($overdue_loans)) {
        echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
        echo "<tr><th>Loan ID</th><th>Customer</th><th>Amount</th><th>Status</th><th>Overdue Interest</th><th>Action</th></tr>\n";
        
        foreach ($overdue_loans as $loan) {
            // Calculate overdue interest using the same logic as in customer_account.php
            $overdue_interest = 0;
            $base_date = !empty($loan['disbursement_date']) ? $loan['disbursement_date'] : $loan['created_at'];
            $payback_date = null;
            
            if (!empty($base_date)) {
                $base = new DateTime($base_date);
                if (($loan['loan_term_type'] ?? '') === 'weeks' && !empty($loan['loan_term_weeks'])) {
                    $base->modify('+' . intval($loan['loan_term_weeks']) . ' weeks');
                } elseif (!empty($loan['loan_term_months'])) {
                    $base->modify('+' . intval($loan['loan_term_months']) . ' months');
                }
                $payback_date = $base->format('Y-m-d');
            }
            
            $today = new DateTime();
            if ($payback_date && strtolower($loan['status']) === 'overdue' && $today > new DateTime($payback_date)) {
                $principal = floatval($loan['loan_amount']);
                $rate = floatval($loan['interest_rate']);
                $term_type = $loan['loan_term_type'] ?? 'months';
                $term_length = ($term_type === 'weeks') ? intval($loan['loan_term_weeks']) : intval($loan['loan_term_months']);
                $interval = ($term_type === 'weeks') ? 'P' . $term_length . 'W' : 'P' . $term_length . 'M';
                $maturity = new DateTime($payback_date);
                $periods = 0;
                while ($today > $maturity) {
                    $periods++;
                    $maturity->add(new DateInterval($interval));
                }
                if ($periods > 0) {
                    $overdue_interest = $periods * ($rate / 100) * $principal;
                }
            }
            
            echo "<tr>";
            echo "<td>#{$loan['loan_id']}</td>";
            echo "<td>{$loan['customer_name']}</td>";
            echo "<td>" . number_format($loan['loan_amount']) . "</td>";
            echo "<td>{$loan['status']}</td>";
            echo "<td>" . number_format($overdue_interest, 2) . "</td>";
            echo "<td>";
            if ($overdue_interest > 0) {
                echo "<a href='admin/customer_account.php?id={$loan['customer_id']}' target='_blank' class='btn btn-warning btn-sm'>View/Waive</a>";
            } else {
                echo "<span style='color: green;'>No overdue interest</span>";
            }
            echo "</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
    } else {
        echo "<p>❌ No overdue loans found. Create some overdue loans to test the waive feature.</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p>❌ <strong>ERROR:</strong> " . $e->getMessage() . "</p>\n";
}

// Test 2: Check if waive functionality is properly implemented
echo "<h3>🔧 Testing Waive Implementation</h3>\n";

$implementation_checks = [
    'admin/customer_account.php' => 'Admin version',
    'officer/customer_account.php' => 'Officer version'
];

foreach ($implementation_checks as $file => $description) {
    $file_path = __DIR__ . '/' . $file;
    if (file_exists($file_path)) {
        $content = file_get_contents($file_path);
        $has_waive_button = strpos($content, 'openWaiveModal') !== false;
        $has_waive_modal = strpos($content, 'waiveModal') !== false;
        $has_waive_handler = strpos($content, 'waive_interest') !== false;
        
        echo "<p><strong>$description:</strong></p>\n";
        echo "<ul>\n";
        echo "<li>" . ($has_waive_button ? '✅' : '❌') . " Waive button implemented</li>\n";
        echo "<li>" . ($has_waive_modal ? '✅' : '❌') . " Waive modal implemented</li>\n";
        echo "<li>" . ($has_waive_handler ? '✅' : '❌') . " Waive form handler implemented</li>\n";
        echo "</ul>\n";
    } else {
        echo "<p>❌ <strong>$description:</strong> File not found</p>\n";
    }
}

// Test 3: Check payment method support for waivers
echo "<h3>💳 Testing Payment Method Support</h3>\n";

try {
    // Check if 'waiver' is a valid payment method
    $stmt = $pdo->prepare("
        SELECT DISTINCT payment_method 
        FROM loan_payments 
        WHERE payment_method IS NOT NULL 
        ORDER BY payment_method
    ");
    $stmt->execute();
    $payment_methods = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<p><strong>Current payment methods in system:</strong></p>\n";
    echo "<ul>\n";
    foreach ($payment_methods as $method) {
        echo "<li>" . htmlspecialchars($method) . "</li>\n";
    }
    echo "</ul>\n";
    
    if (in_array('waiver', $payment_methods)) {
        echo "<p>✅ <strong>Waiver payment method already exists in system</strong></p>\n";
    } else {
        echo "<p>ℹ️ <strong>Waiver payment method will be created when first waiver is processed</strong></p>\n";
    }
    
} catch (Exception $e) {
    echo "<p>❌ <strong>ERROR checking payment methods:</strong> " . $e->getMessage() . "</p>\n";
}

echo "<h3>🔗 Quick Test Links</h3>\n";
echo "<ul>\n";
echo "<li><a href='admin/customers.php' target='_blank'>Admin Customers</a> - Navigate to a customer with overdue loans</li>\n";
echo "<li><a href='officer/customers.php' target='_blank'>Officer Customers</a> - Navigate to a customer with overdue loans</li>\n";
echo "<li><a href='admin/loans.php' target='_blank'>Admin Loans</a> - Check loan statuses</li>\n";
echo "<li><a href='officer/loans.php' target='_blank'>Officer Loans</a> - Check loan statuses</li>\n";
echo "</ul>\n";

echo "<h3>📋 Feature Summary</h3>\n";
echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #007bff;'>\n";
echo "<h4>✅ Waive Interest Feature Implementation:</h4>\n";
echo "<ul>\n";
echo "<li><strong>UI Component:</strong> Waive button appears only for overdue loans with interest</li>\n";
echo "<li><strong>Modal Interface:</strong> Professional popup with reason selection and notes</li>\n";
echo "<li><strong>Backend Logic:</strong> Records waived interest as negative payment</li>\n";
echo "<li><strong>Audit Trail:</strong> Full documentation with reason and notes</li>\n";
echo "<li><strong>Dual Access:</strong> Available to both admin and officer roles</li>\n";
echo "<li><strong>Safety Features:</strong> Confirmation dialogs and warnings</li>\n";
echo "</ul>\n";
echo "</div>\n";

echo "<h3>🎯 How to Test:</h3>\n";
echo "<ol>\n";
echo "<li>Find a customer with an overdue loan (check table above)</li>\n";
echo "<li>Navigate to their customer account page</li>\n";
echo "<li>Look for the 'Waive' button next to overdue loans</li>\n";
echo "<li>Click 'Waive' to open the modal</li>\n";
echo "<li>Select a reason and add notes</li>\n";
echo "<li>Confirm the waiver</li>\n";
echo "<li>Verify the interest is removed from the balance</li>\n";
echo "</ol>\n";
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
.btn {
    display: inline-block;
    padding: 5px 10px;
    background: #ffc107;
    color: #000;
    text-decoration: none;
    border-radius: 4px;
    font-size: 12px;
}
.btn:hover { background: #e0a800; }
</style>
