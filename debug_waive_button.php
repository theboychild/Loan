<?php
// Debug script to check waive button functionality
require_once 'config.php';
require_once 'functions.php';

echo "<h2>🔧 Waive Button Debug Test</h2>\n";

// Test 1: Check if we have overdue loans
echo "<h3>📅 Checking for Overdue Loans</h3>\n";

try {
    $stmt = $pdo->prepare("
        SELECT l.*, c.customer_name
        FROM loans l
        LEFT JOIN customers c ON l.customer_id = c.customer_id
        WHERE l.status = 'overdue'
        ORDER BY l.created_at DESC
        LIMIT 3
    ");
    $stmt->execute();
    $overdue_loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Found " . count($overdue_loans) . " overdue loans:</strong></p>\n";
    
    if (!empty($overdue_loans)) {
        foreach ($overdue_loans as $loan) {
            echo "<p>Loan #{$loan['loan_id']} - Customer: " . htmlspecialchars($loan['customer_name']) . "</p>\n";
            echo "<p><a href='admin/customer_account.php?id={$loan['customer_id']}' target='_blank' class='btn btn-primary'>Test Waive Button</a></p>\n";
            echo "<hr>\n";
        }
    } else {
        echo "<p>❌ No overdue loans found. Create some overdue loans to test.</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p>❌ ERROR: " . $e->getMessage() . "</p>\n";
}

// Test 2: Check JavaScript implementation
echo "<h3>📱 Checking JavaScript Implementation</h3>\n";

$admin_file = __DIR__ . '/admin/customer_account.php';
$officer_file = __DIR__ . '/officer/customer_account.php';

echo "<p><strong>Admin Version:</strong></p>\n";
if (file_exists($admin_file)) {
    $admin_content = file_get_contents($admin_file);
    
    $has_waive_function = strpos($admin_content, 'function openWaiveModal') !== false;
    $has_waive_modal = strpos($admin_content, 'id="waiveModal"') !== false;
    $has_input_field = strpos($admin_content, 'id="waiveInterestAmountInput"') !== false;
    $has_close_function = strpos($admin_content, 'function closeWaiveModal') !== false;
    $has_conflict = strpos($admin_content, 'id="waiveInterestAmount"') !== false;
    
    echo "<ul>\n";
    echo "<li>" . ($has_waive_function ? '✅' : '❌') . " openWaiveModal function exists</li>\n";
    echo "<li>" . ($has_waive_modal ? '✅' : '❌') . " waiveModal exists</li>\n";
    echo "<li>" . ($has_input_field ? '✅' : '❌') . " waiveInterestAmountInput exists</li>\n";
    echo "<li>" . ($has_close_function ? '✅' : '❌') . " closeWaiveModal function exists</li>\n";
    echo "<li>" . (!$has_conflict ? '✅' : '❌') . " No conflicting hidden field</li>\n";
    echo "</ul>\n";
} else {
    echo "<p>❌ Admin file not found</p>\n";
}

echo "<p><strong>Officer Version:</strong></p>\n";
if (file_exists($officer_file)) {
    $officer_content = file_get_contents($officer_file);
    
    $has_waive_function = strpos($officer_content, 'function openWaiveModal') !== false;
    $has_waive_modal = strpos($officer_content, 'id="waiveModal"') !== false;
    $has_input_field = strpos($officer_content, 'id="waiveInterestAmountInput"') !== false;
    $has_close_function = strpos($officer_content, 'function closeWaiveModal') !== false;
    $has_conflict = strpos($officer_content, 'id="waiveInterestAmount"') !== false;
    
    echo "<ul>\n";
    echo "<li>" . ($has_waive_function ? '✅' : '❌') . " openWaiveModal function exists</li>\n";
    echo "<li>" . ($has_waive_modal ? '✅' : '❌') . " waiveModal exists</li>\n";
    echo "<li>" . ($has_input_field ? '✅' : '❌') . " waiveInterestAmountInput exists</li>\n";
    echo "<li>" . ($has_close_function ? '✅' : '❌') . " closeWaiveModal function exists</li>\n";
    echo "<li>" . (!$has_conflict ? '✅' : '❌') . " No conflicting hidden field</li>\n";
    echo "</ul>\n";
} else {
    echo "<p>❌ Officer file not found</p>\n";
}

// Test 3: Check button HTML generation
echo "<h3>🔍 Checking Button HTML Generation</h3>\n";

echo "<p><strong>Sample Button HTML:</strong></p>\n";
echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 4px; font-size: 12px;'>\n";
echo htmlspecialchars("<button type=\"button\" class=\"btn btn-warning btn-sm\" onclick=\"openWaiveModal(123, 1500.00, 'KES 1,500.00');\" title=\"Waive Overdue Interest\">\n");
echo "    <i class=\"fas fa-hand-holding-usd\"></i> Waive\n");
echo "</button>");
echo "</pre>\n";

// Test 4: Provide JavaScript debugging tips
echo "<h3>🐛 JavaScript Debugging Tips</h3>\n";

echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107;'>\n";
echo "<h4>🔍 How to Debug:</h4>\n";
echo "<ol>\n";
echo "<li><strong>Open Browser Console:</strong> Press F12 and go to Console tab</li>\n";
echo "<li><strong>Click Waive Button:</strong> Click the waive button on an overdue loan</li>\n";
echo "<li><strong>Check for Errors:</strong> Look for JavaScript errors in console</li>\n";
echo "<li><strong>Test Function:</strong> Type <code>openWaiveModal(1, 100, 'KES 100')</code> in console</li>\n";
echo "<li><strong>Check Modal:</strong> Verify modal appears with correct data</li>\n";
echo "</ol>\n";
echo "</div>\n";

echo "<h3>🔧 Common Issues & Solutions</h3>\n";

echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 8px;'>\n";
echo "<h4>⚠️ Common Problems:</h4>\n";
echo "<ul>\n";
echo "<li><strong>JavaScript Not Loading:</strong> Check if script tags are properly closed</li>\n";
echo "<li><strong>Function Not Found:</strong> Verify openWaiveModal function exists</li>\n";
echo "<li><strong>Modal Not Found:</strong> Check if waiveModal element exists</li>\n";
echo "<li><strong>Input Field Missing:</strong> Verify waiveInterestAmountInput exists</li>\n";
echo "<li><strong>Form Submission:</strong> Check if form action and method are correct</li>\n";
echo "</ul>\n";
echo "</div>\n";

echo "<h3>🔗 Quick Test Links</h3>\n";
echo "<ul>\n";
echo "<li><a href='admin/customers.php' target='_blank'>Admin Customers</a> - Find overdue loans</li>\n";
echo "<li><a href='officer/customers.php' target='_blank'>Officer Customers</a> - Find overdue loans</li>\n";
echo "<li><a href='test_editable_interest.php' target='_blank'>Feature Test</a> - Comprehensive testing</li>\n";
echo "</ul>\n";

echo "<h3>📋 Manual Testing Checklist</h3>\n";

echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745;'>\n";
echo "<h4>✅ Testing Steps:</h4>\n";
echo "<ol>\n";
echo "<li>Navigate to customer with overdue loan</li>\n";
echo "<li>Locate the 'Waive' button in the actions column</li>\n";
echo "<li>Click the waive button</li>\n";
echo "<li>Verify modal opens with loan information</li>\n";
echo "<li>Check that calculated interest appears as reference</li>\n";
echo "<li>Verify editable input field shows calculated amount</li>\n";
echo "<li>Try changing the amount in the input field</li>\n";
echo "<li>Verify warning message updates dynamically</li>\n";
echo "<li>Select a reason from dropdown</li>\n";
echo "<li>Click 'Record Interest' button</li>\n";
echo "<li>Verify success message appears</li>\n";
echo "<li>Check that loan balance is updated</li>\n";
echo "</ol>\n";
echo "</div>\n";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
h2 { color: #2c3e50; border-bottom: 2px solid #2c3e50; padding-bottom: 10px; }
h3 { color: #3498db; margin-top: 20px; }
p { margin: 10px 0; }
strong { color: #007bff; }
pre { background: #f8f9fa; padding: 10px; border-radius: 4px; overflow-x: auto; }
ul { margin: 10px 0; }
li { margin: 5px 0; }
.btn {
    display: inline-block;
    padding: 8px 16px;
    background: #007bff;
    color: white;
    text-decoration: none;
    border-radius: 4px;
    font-size: 14px;
}
.btn:hover { background: #0056b3; }
hr { border: none; border-top: 1px solid #ddd; margin: 20px 0; }
</style>
