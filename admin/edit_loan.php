<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdmin();

$loan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$loan_id) {
    if (isset($_GET['modal']) && $_GET['modal'] == 1) {
        echo '<div class="alert alert-danger">Invalid loan ID.</div>';
        exit();
    } else {
        header('Location: loans.php');
        exit();
    }
}

// Fetch loan
$stmt = $pdo->prepare('SELECT * FROM loans WHERE loan_id = ?');
$stmt->execute([$loan_id]);
$loan = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$loan) {
    if (isset($_GET['modal']) && $_GET['modal'] == 1) {
        echo '<div class="alert alert-danger">Loan not found.</div>';
        exit();
    } else {
        header('Location: loans.php');
        exit();
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $interest = isset($_POST['interest_rate']) ? trim($_POST['interest_rate']) : '';
    $term_type = isset($loan['loan_term_type']) ? $loan['loan_term_type'] : 'months';
    $loan_term_months = isset($loan['loan_term_months']) ? intval($loan['loan_term_months']) : 0;
    $loan_term_weeks = isset($loan['loan_term_weeks']) ? intval($loan['loan_term_weeks']) : 0;
    $valid_term = false;
    if ($term_type === 'weeks' && $loan_term_weeks > 0) {
        $valid_term = true;
    } elseif ($term_type === 'months' && $loan_term_months > 0) {
        $valid_term = true;
    }
    if ($interest === '' || !is_numeric($interest) || $interest < 0) {
        $error = 'Please provide a valid numeric interest rate.';
    } elseif (!$valid_term) {
        $error = 'Loan term (' . htmlspecialchars($term_type) . ') for this loan is missing or invalid. Please correct this loan record.';
    } else {
        try {
            // Update the interest rate only
            $stmt = $pdo->prepare('UPDATE loans SET interest_rate = ? WHERE loan_id = ?');
            $stmt->execute([$interest, $loan_id]);

            // Fetch updated loan details
            $stmt = $pdo->prepare('SELECT * FROM loans WHERE loan_id = ?');
            $stmt->execute([$loan_id]);
            $loan = $stmt->fetch(PDO::FETCH_ASSOC);

            // Delete old schedule
            $del = $pdo->prepare('DELETE FROM loan_schedule WHERE loan_id = ?');
            $del->execute([$loan_id]);

            // Recalculate and generate new schedule
            generateLoanSchedule(
                $loan_id,
                $loan['loan_amount'],
                $interest,
                $term_type === 'weeks' ? $loan_term_weeks : $loan_term_months,
                $loan['application_date'],
                $term_type
            );

            header('Location: customer_account.php?id=' . $loan['customer_id'] . '&msg=loan_updated');
            exit();
        } catch (Throwable $e) {
            $error = 'An error occurred while updating the loan: ' . $e->getMessage();
            error_log('[edit_loan.php] ' . $e->getMessage() . "\n" . $e->getTraceAsString());
        }
    }
}
?>
<?php if (isset($_GET['modal']) && $_GET['modal'] == 1): ?>
    <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Loan #<?php echo $loan_id; ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
    <div class="modal-body">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="post" action="edit_loan.php?id=<?php echo $loan_id; ?>&modal=1">
            <div class="form-group mb-3">
                <label class="form-label">Interest Rate (%)</label>
                <input type="text" name="interest_rate" class="form-control" value="<?php echo htmlspecialchars($loan['interest_rate']); ?>" required>
                <small class="text-muted">Enter the new annual interest rate for this loan.</small>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-secondary" onclick="closeEditLoanModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
<?php else: ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Edit Loan - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <?php include '../includes/theme_support.php'; ?>
</head>
<body class="theme-<?php echo $current_theme; ?>">
    <div class="admin-container">
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Ensure sidebar is expanded by default
            var sidebar = document.querySelector('.modern-sidebar');
            var body = document.body;
            if (sidebar) {
                sidebar.classList.remove('collapsed');
                body.classList.remove('sidebar-collapsed');
                var container = sidebar.closest('.admin-container, .officer-container');
                if (container) container.classList.remove('sidebar-collapsed');
            }
        });
        </script>
        <?php $user_type = 'admin'; $base_path = '../'; include '../includes/sidebar_template.php'; ?>
        <div class="admin-main">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-edit"></i> Edit Loan #<?php echo $loan_id; ?></h2>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <div class="form-group">
                            <label>Interest Rate (%)</label>
                            <input type="text" name="interest_rate" class="form-control" value="<?php echo htmlspecialchars($loan['interest_rate']); ?>">
                        </div>
                        <div style="margin-top: 12px;">
                            <button class="btn btn-primary">Save</button>
                            <a href="customer_account.php?id=<?php echo $loan['customer_id']; ?>" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php endif; ?>
