<?php
// process_auto_fines.php
// Dedicated handler for automatic fines logic

require_once 'config.php';
require_once 'functions.php';

// Example: Fetch current auto-fine settings from DB or config
function get_auto_fine_settings() {
    // Replace with actual DB/config fetch logic
    return [
        'enabled' => true,
        'fine_amount' => 50.00,
        'fine_type' => 'fixed', // or 'percentage'
    ];
}

// Example: Update auto-fine settings
function update_auto_fine_settings($settings) {
    // Replace with actual DB/config update logic
    // ...
    return true;
}

// Example: Apply auto-fines to overdue accounts
function apply_auto_fines() {
    $settings = get_auto_fine_settings();
    if (!$settings['enabled']) return false;
    // Fetch overdue accounts and apply fines logic here
    // ...
    return true;
}

// Handle POST for updating settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_fines'])) {
    $new_settings = [
        'enabled' => isset($_POST['enabled']) ? (bool)$_POST['enabled'] : false,
        'fine_amount' => floatval($_POST['fine_amount']),
        'fine_type' => $_POST['fine_type'],
    ];
    update_auto_fine_settings($new_settings);
    $message = 'Auto-fine settings updated.';
}

$settings = get_auto_fine_settings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Auto-Fine Settings</title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
</head>
<body>
    <h1>Automatic Fines Settings</h1>
    <?php if (!empty($message)) echo '<p style="color:green;">' . htmlspecialchars($message) . '</p>'; ?>
    <form method="post">
        <label>
            <input type="checkbox" name="enabled" value="1" <?php if ($settings['enabled']) echo 'checked'; ?>>
            Enable Auto-Fines
        </label><br><br>
        <label>
            Fine Amount: <input type="number" step="0.01" name="fine_amount" value="<?php echo htmlspecialchars($settings['fine_amount']); ?>">
        </label><br><br>
        <label>
            Fine Type:
            <select name="fine_type">
                <option value="fixed" <?php if ($settings['fine_type'] === 'fixed') echo 'selected'; ?>>Fixed</option>
                <option value="percentage" <?php if ($settings['fine_type'] === 'percentage') echo 'selected'; ?>>Percentage</option>
            </select>
        </label><br><br>
        <button type="submit" name="update_fines">Update Settings</button>
    </form>
    <hr>
    <form method="post">
        <button type="submit" name="apply_fines">Apply Auto-Fines Now</button>
    </form>
    <?php
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_fines'])) {
        if (apply_auto_fines()) {
            echo '<p style="color:green;">Auto-fines applied successfully.</p>';
        } else {
            echo '<p style="color:red;">Auto-fines could not be applied (maybe disabled).</p>';
        }
    }
    ?>
</body>
</html>
