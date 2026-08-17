<?php
// Grant officer access to a specific loan (admin only)
require_once '../config.php';
require_once dirname(__DIR__) . '/functions.php';
session_start();
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $officer_id = intval($_POST['officer_id'] ?? 0);
    $loan_id = intval($_POST['loan_id'] ?? 0);
    $admin_id = $_SESSION['user_id'];
    $errors = [];
    $success = false;

    if (!$officer_id || !$loan_id) {
        $errors[] = 'Officer and Loan must be selected.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT IGNORE INTO officer_loan_access (officer_id, loan_id, granted_by) VALUES (?, ?, ?)");
            $stmt->execute([$officer_id, $loan_id, $admin_id]);
            $success = true;
            // Notify both admin and officer
            $loan_stmt = $pdo->prepare("SELECT officer_id FROM loans WHERE loan_id = ?");
            $loan_stmt->execute([$loan_id]);
            $loan_row = $loan_stmt->fetch(PDO::FETCH_ASSOC);
            if (function_exists('sendNotification')) {
                $msg = "You have been granted access to Loan #$loan_id.";
                sendNotification($officer_id, 'Loan Access Granted', $msg, 'system', $admin_id);
                $admin_msg = "Access to Loan #$loan_id has been granted to Officer #$officer_id.";
                sendNotification($admin_id, 'Loan Access Granted', $admin_msg, 'system', $admin_id);
            }
            // Redirect to avoid resubmission and show success
            header('Location: grant_officer_loan_access.php?loan_id=' . urlencode($loan_id) . '&success=1');
            exit();
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Get loan_id from GET or POST
$loan_id = isset($_GET['loan_id']) ? intval($_GET['loan_id']) : (isset($_POST['loan_id']) ? intval($_POST['loan_id']) : 0);

// Fetch loan and officer info
$loan = null;
$officer_who_added = null;
if ($loan_id) {
    $stmt = $pdo->prepare("SELECT l.*, u.username as officer_name, u.user_id as officer_id FROM loans l LEFT JOIN users u ON l.officer_id = u.user_id WHERE l.loan_id = ?");
    $stmt->execute([$loan_id]);
    $loan = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($loan) {
        $officer_who_added = [
            'user_id' => $loan['officer_id'],
            'username' => $loan['officer_name']
        ];
    }
}

// Fetch all officers except the one who added the loan
$officers = $pdo->query("SELECT user_id, username FROM users WHERE user_type = 'officer' AND is_active = 1 ORDER BY username")->fetchAll(PDO::FETCH_ASSOC);
if ($officer_who_added) {
    $officers = array_filter($officers, function($o) use ($officer_who_added) { return $o['user_id'] != $officer_who_added['user_id']; });
}

// Fetch officers who have access to this loan (excluding the original officer)
$foreign_officers = [];
if ($loan_id && $officer_who_added) {
    $stmt = $pdo->prepare("SELECT o.user_id, o.username FROM officer_loan_access a JOIN users o ON a.officer_id = o.user_id WHERE a.loan_id = ? AND o.user_id != ?");
    $stmt->execute([$loan_id, $officer_who_added['user_id']]);
    $foreign_officers = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Only show this loan in the dropdown if not already set
$loans = [];
if (!$loan_id) {
    $loans = $pdo->query("SELECT loan_id, customer_id FROM loans ORDER BY loan_id DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grant Loan Access - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php include '../includes/theme_support.php'; ?>
</head>
<body class="theme-<?php echo $current_theme; ?>">
    <div class="admin-container">
        <?php 
        $user_type = 'admin';
        $app_name = APP_NAME;
        $app_version = APP_VERSION;
        $base_path = '../';
        include '../includes/sidebar_template.php'; 
        ?>
        <div class="admin-main">
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-user-shield"></i> Manage Officer Access to Loan</h1>
                    <p>Assign loan access to officers</p>
                </div>
            </div>
            <div class="card" style="max-width: 600px; margin: 0 auto;">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-user-plus"></i> Grant Access</h2>
                </div>
                <div class="card-body">
                    <?php if ($loan_id && $loan && $officer_who_added): ?>
                        <p style="font-size:1.1em; margin-bottom:1.5em;">
                            This Loan #<?php echo $loan_id; ?> was added by <strong><?php echo htmlspecialchars($officer_who_added['username']); ?></strong> --<?php echo $officer_who_added['user_id']; ?>
                        </p>
                    <?php endif; ?>
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $error): ?>
                                <p><?php echo htmlspecialchars($error); ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif (!empty($success) || isset($_GET['success'])): ?>
                        <div class="alert alert-success">Access granted successfully!</div>
                    <?php endif; ?>
                    <form method="POST">
                        <?php if ($loan_id): ?>
                            <input type="hidden" name="loan_id" value="<?php echo $loan_id; ?>">
                        <?php endif; ?>
                        <div class="mb-3">
                            <label for="officer_id" class="form-label">Officer:</label>
                            <select name="officer_id" id="officer_id" class="form-select" required>
                                <option value="">Select Officer</option>
                                <?php foreach ($officers as $off): ?>
                                    <option value="<?php echo $off['user_id']; ?>"><?php echo htmlspecialchars($off['username']) . ' --' . $off['user_id']; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (!$loan_id): ?>
                        <div class="mb-3">
                            <label for="loan_id" class="form-label">Loan:</label>
                            <select name="loan_id" id="loan_id" class="form-select" required>
                                <option value="">Select Loan</option>
                                <?php foreach ($loans as $loan): ?>
                                    <option value="<?php echo $loan['loan_id']; ?>">Loan #<?php echo $loan['loan_id']; ?> (Customer <?php echo $loan['customer_id']; ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-user-plus"></i> Grant Access</button>
                    </form>
                    <?php if ($loan_id && count($foreign_officers) > 0): ?>
                        <hr>
                        <form method="POST" action="revoke_officer_access.php" style="margin-top:1em;">
                            <input type="hidden" name="loan_id" value="<?php echo $loan_id; ?>">
                            <div class="mb-3">
                                <label for="revoke_officer_id" class="form-label">Revoke Access from Officer:</label>
                                <select name="officer_id" id="revoke_officer_id" class="form-select" required>
                                    <option value="">Select Officer to Revoke</option>
                                    <?php foreach ($foreign_officers as $off): ?>
                                        <option value="<?php echo $off['user_id']; ?>"><?php echo htmlspecialchars($off['username']) . ' --' . $off['user_id']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-danger"><i class="fas fa-user-times"></i> Revoke Access</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
