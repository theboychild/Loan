<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdminOrOfficer();

$server_year_utc = gmdate('Y');
$server_year_local = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Reports Year Test</title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="../assets/css/style.css" />
    <?php include '../includes/theme_support.php'; ?>
</head>
<body class="theme-<?php echo $current_theme; ?>" style="padding: 20px;">
    <h1>Report Footer Year - Unit Tests</h1>
    <p>Server UTC Year: <strong id="serverUtcYear"><?php echo htmlspecialchars($server_year_utc); ?></strong></p>
    <p>Server Local Year: <strong id="serverLocalYear"><?php echo htmlspecialchars($server_year_local); ?></strong></p>
    <p>Client Local Year (JS): <strong id="clientYear"></strong></p>
    <hr />
    <div id="results"></div>

    <script>
    function getCurrentYearLocal() { return new Date().getFullYear(); }
    function assertEqual(name, a, b) {
        var ok = String(a) === String(b);
        var line = document.createElement('div');
        line.style.padding = '6px 0';
        line.style.color = ok ? 'var(--success-green)' : 'var(--danger-red)';
        line.textContent = (ok ? 'PASS' : 'FAIL') + ' - ' + name + ': ' + a + ' vs ' + b;
        document.getElementById('results').appendChild(line);
        return ok;
    }
    (function runTests(){
        var clientYear = getCurrentYearLocal();
        document.getElementById('clientYear').textContent = clientYear;
        var serverUtc = document.getElementById('serverUtcYear').textContent;
        var serverLocal = document.getElementById('serverLocalYear').textContent;
        assertEqual('Client year equals server local year', clientYear, serverLocal);
        // UTC may differ around year boundaries depending on server timezone; ensure same in common cases
        assertEqual('Client year equals server UTC year (common)', clientYear, serverUtc);
    })();
    </script>
</body>
</html>
