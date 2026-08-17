<?php
// Test script for backdating functionality
require_once 'config.php';
require_once 'functions.php';

// Test dates
$test_dates = [
    date('Y-m-d'),           // Today (should pass)
    date('Y-m-d', strtotime('-1 month')),  // 1 month ago (should pass)
    date('Y-m-d', strtotime('-6 months')), // 6 months ago (should pass)
    date('Y-m-d', strtotime('-2 years')), // 2 years ago (should pass)
    date('Y-m-d', strtotime('-5 years')), // 5 years ago (should pass)
    date('Y-m-d', strtotime('-8 years')), // Exactly 8 years ago (should pass)
    date('Y-m-d', strtotime('-8 years - 1 day')), // More than 8 years ago (should fail)
    date('Y-m-d', strtotime('+1 month')),  // 1 month in future (should pass)
    date('Y-m-d', strtotime('+1 year')),   // Exactly 1 year in future (should pass)
    date('Y-m-d', strtotime('+1 year + 1 day')), // More than 1 year in future (should fail)
];

echo "<h2>Testing Customer Application Date Validation</h2>\n";
echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
echo "<tr><th>Date</th><th>Result</th><th>Message</th></tr>\n";

foreach ($test_dates as $date) {
    $validation = validateCustomerApplicationDate($date);
    $status = $validation['valid'] ? '✅ PASS' : '❌ FAIL';
    $message = $validation['message'] ?? 'Valid date';
    
    echo "<tr>";
    echo "<td>$date</td>";
    echo "<td>$status</td>";
    echo "<td>$message</td>";
    echo "</tr>\n";
}

echo "</table>\n";

// Test the old validation for comparison
echo "<h2>Testing Original Application Date Validation (No Backdating)</h2>\n";
echo "<table border='1' cellpadding='5' cellspacing='0'>\n";
echo "<tr><th>Date</th><th>Result</th><th>Message</th></tr>\n";

foreach ($test_dates as $date) {
    $validation = validateApplicationDate($date);
    $status = $validation['valid'] ? '✅ PASS' : '❌ FAIL';
    $message = $validation['message'] ?? 'Valid date';
    
    echo "<tr>";
    echo "<td>$date</td>";
    echo "<td>$status</td>";
    echo "<td>$message</td>";
    echo "</tr>\n";
}

echo "</table>\n";

echo "<h2>Summary</h2>\n";
echo "<p>The new <code>validateCustomerApplicationDate()</code> function allows backdating up to 8 years in the past and future dates up to 1 year ahead.</p>\n";
echo "<p>The original <code>validateApplicationDate()</code> function still prevents any backdating for other parts of the system.</p>\n";
?>
