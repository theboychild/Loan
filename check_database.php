<?php
// Database diagnostics helper
require_once 'config.php';

header('Content-Type: text/plain; charset=utf-8');

echo "Database diagnostics for application\n";
echo "-------------------------------\n";

// Show current DSN/DB name used in config (non-sensitive)
$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'loans_db';
// Show connection status
try {
    if (!isset($pdo)) {
        throw new Exception('PDO instance not available.');
    }
    echo "Connected to MySQL on host: $host\n";
    echo "Using database: $dbname\n\n";

    // List tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_NUM);
    $table_list = array_map(function($t){return $t[0];}, $tables);

    echo "Tables found (count=" . count($table_list) . "):\n";
    foreach ($table_list as $t) echo " - $t\n";
    echo "\n";

    // Required tables list (based on schema_complete.sql)
    $required = [
        'users','customers','loans','loan_payments','loan_schedule','notifications',
        'notification_replies','password_resets','password_reset_requests','password_reset_codes',
        'customer_documents','audit_log'
    ];

    $missing = array_diff($required, $table_list);
    if (empty($missing)) {
        echo "All required tables exist.\n";
    } else {
        echo "Missing tables (" . count($missing) . "):\n";
        foreach ($missing as $m) echo " - $m\n";
        echo "\n";
        echo "If tables are missing, import `schema_complete.sql` into MySQL (phpMyAdmin or mysql cli).\n";
        echo "Example (PowerShell):\n";
        echo "mysql -u root -p loans_db < schema_complete.sql\n";
    }

} catch (Exception $e) {
    echo "Connection or check failed: " . $e->getMessage() . "\n";
    echo "Make sure MySQL is running and credentials in config.php are correct.\n";
}

?>
