<?php
// Simulate recording a form fee to test server-side logic
chdir(__DIR__ . '/..');
require_once 'config.php';
require_once 'functions.php';

$loan_id = isset($argv[1]) ? (int)$argv[1] : 7; // override with CLI arg
$amount = isset($argv[2]) ? floatval($argv[2]) : 10000;
$payment_date = date('Y-m-d H:i:s');
$method = 'cash';
$txref = 'SIMTEST-' . time();
$received_by = isset($argv[3]) ? (int)$argv[3] : 1; // admin/officer user id
$notes = 'form simulation test';

echo "Testing recordLoanPayment for loan_id={$loan_id}, amount={$amount}\n";
try {
    $result = recordLoanPayment($loan_id, $amount, $payment_date, $method, $txref, $received_by, $notes);
    echo "Result:\n";
    var_export($result);
    echo "\n";

    // Check form_fees for this loan
    $stmt = $pdo->prepare("SELECT * FROM form_fees WHERE loan_id = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$loan_id]);
    $fees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "form_fees rows for loan $loan_id:\n";
    var_export($fees);
    echo "\n";
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
<?php
// Simulate recording a form fee to test server-side logic
chdir(__DIR__ . '/..');
require_once 'config.php';
require_once 'functions.php';

$loan_id = isset($argv[1]) ? (int)$argv[1] : 7; // override with CLI arg
$amount = isset($argv[2]) ? floatval($argv[2]) : 10000;
$payment_date = date('Y-m-d H:i:s');
$method = 'cash';
$txref = 'SIMTEST-' . time();
$received_by = isset($argv[3]) ? (int)$argv[3] : 1; // admin/officer user id
$notes = 'form simulation test';

echo "Testing recordLoanPayment for loan_id={$loan_id}, amount={$amount}\n";
try {
    $result = recordLoanPayment($loan_id, $amount, $payment_date, $method, $txref, $received_by, $notes);
    echo "Result:\n";
    var_export($result);
    echo "\n";

    // Check form_fees for this loan
    $stmt = $pdo->prepare("SELECT * FROM form_fees WHERE loan_id = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$loan_id]);
    $fees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "form_fees rows for loan $loan_id:\n";
    var_export($fees);
    echo "\n";
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}

echo "Done.\n";