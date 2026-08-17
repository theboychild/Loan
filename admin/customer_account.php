
<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
// Officer version: identical to admin, but restricts delete/edit/approval/reject actions

$user_id = $_SESSION['user_id'] ?? null;
$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['customer_id']) ? (int)$_POST['customer_id'] : 0);

$fee_success = null;
$fee_error = null;

// Handle waive/forgive interest form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'waive_interest') {
    $loan_id = isset($_POST['loan_id']) ? (int)$_POST['loan_id'] : 0;
    $waive_amount = isset($_POST['waive_amount']) ? floatval($_POST['waive_amount']) : 0;
    $reason = isset($_POST['reason']) ? sanitize($_POST['reason']) : '';
    $notes = isset($_POST['notes']) ? sanitize($_POST['notes']) : '';

    if ($loan_id > 0 && $waive_amount > 0 && !empty($reason)) {
        try {
            // Record the forgiven amount as a NEGATIVE credit payment (reduces balance)
            $payment_date = date('Y-m-d H:i:s');
            $transaction_ref = 'WAIVED_' . time();
            $waive_notes = "Overdue interest forgiven. Reason: " . ucwords(str_replace('_', ' ', $reason)) . ($notes ? ". Notes: $notes" : '');

            // Insert directly as a negative payment record (waiver/credit)
            $stmt_waive = $pdo->prepare("
                INSERT INTO loan_payments
                    (loan_id, payment_amount, principal_amount, interest_amount,
                     payment_date, payment_method, transaction_reference, received_by, notes)
                VALUES (?, ?, 0, ?, ?, 'waivered', ?, ?, ?)
            ");
            $pos = abs($waive_amount);
            $stmt_waive->execute([
                $loan_id, $pos, $pos,
                $payment_date, $transaction_ref, $user_id, $waive_notes
            ]);

            $_SESSION['waive_success'] = formatCurrency($waive_amount) . " of overdue interest has been forgiven for Loan #$loan_id.";
        } catch (Exception $e) {
            $_SESSION['waive_error'] = "Error forgiving interest: " . $e->getMessage();
        }
    } else {
        $_SESSION['waive_error'] = "Invalid data: please enter an amount > 0 and select a reason.";
    }

    header("Location: customer_account.php?id={$customer_id}");
    exit();
}

// Handle approve_loan logic above all output
if (isset($_GET['approve_loan']) && $customer_id) {
    $loan_id = (int)$_GET['approve_loan'];
    try {
        // Set loan status to active immediately
        $stmt = $pdo->prepare("UPDATE loans SET status = 'active', approval_date = NOW(), officer_id = ? WHERE loan_id = ? AND customer_id = ?");
        $stmt->execute([$user_id, $loan_id, $customer_id]);
        if ($stmt->rowCount() > 0) {
            $_SESSION['approve_success'] = "Loan #$loan_id has been approved and is now active.";
            header("Location: customer_account.php?id={$customer_id}");
            exit();
        } else {
            $_SESSION['approve_error'] = "Failed to approve loan #$loan_id. It may already be approved or does not exist.";
            header("Location: customer_account.php?id={$customer_id}");
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['approve_error'] = "Database error: " . $e->getMessage();
        header("Location: customer_account.php?id={$customer_id}");
        exit();
    }
}

// Handle form fee recording (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record_form_fee') {
    $loan_id = isset($_POST['loan_id']) ? (int)$_POST['loan_id'] : 0;
    $fee_amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
    $payment_method = isset($_POST['method']) ? sanitize($_POST['method']) : 'cash';
    $transaction_ref = isset($_POST['reference']) ? sanitize($_POST['reference']) : '';
    $notes = isset($_POST['notes']) ? sanitize($_POST['notes']) : 'Form Fee Payment';

    if ($loan_id && $fee_amount > 0 && $customer_id) {
        // Enforce: check if form fee for this loan has already been collected
        try {
            $fee_check = $pdo->prepare("SELECT fee_id, is_collected FROM form_fees WHERE loan_id = ? LIMIT 1");
            $fee_check->execute([$loan_id]);
            $existing_fee = $fee_check->fetch(PDO::FETCH_ASSOC);
            if ($existing_fee && $existing_fee['is_collected']) {
                $fee_error = 'Form fee for this loan has already been collected and cannot be paid again.';
            }
        } catch (Exception $e) {
            $fee_error = 'Error checking form fee status: ' . $e->getMessage();
        }
    }

    if ($loan_id && $fee_amount > 0 && $customer_id && empty($fee_error)) {
        try {
            $payment_date = date('Y-m-d H:i:s');
            $result = recordLoanPayment($loan_id, $fee_amount, $payment_date, $payment_method, $transaction_ref, $user_id, 'form ' . ($notes ?: ''));
            if ($result['success']) {
                $fee_success = 'Form fee of ' . formatCurrency($fee_amount) . ' has been successfully recorded for Loan #' . $loan_id;
                $_SESSION['form_fee_success'] = $fee_success;
                header("Location: customer_account.php?id={$customer_id}");
                exit();
            } else {
                $fee_error = $result['message'] ?? 'Failed to record form fee';
            }
        } catch (Exception $e) {
            $fee_error = 'Error recording form fee: ' . $e->getMessage();
        }

    } elseif (!empty($fee_error)) {
        // Error already set above, will display below
    } else {
        if ($loan_id && $fee_amount > 0 && $customer_id) {
            $fee_error = 'Invalid data provided';
        }
    }
}

$loans_stmt = $pdo->prepare(
    "SELECT * FROM loans WHERE customer_id = ? ORDER BY created_at DESC"
);
$loans_stmt->execute([$customer_id]);
$loans = $loans_stmt->fetchAll(PDO::FETCH_ASSOC);

$payment_history_sql = "
    SELECT lp.*, l.loan_id, l.loan_amount, u.username as received_by_name
    FROM loan_payments lp
    LEFT JOIN loans l ON lp.loan_id = l.loan_id
    LEFT JOIN users u ON lp.received_by = u.user_id
    WHERE l.customer_id = ?
    ORDER BY lp.payment_date DESC
";
$payment_history_stmt = $pdo->prepare($payment_history_sql);
$payment_history_stmt->execute([$customer_id]);
$payment_history = $payment_history_stmt->fetchAll(PDO::FETCH_ASSOC);

$documents = getCustomerDocuments($customer_id) ?? [];

// Fetch customer details for display
$customer = null;
if ($customer_id) {
    $customer_stmt = $pdo->prepare("SELECT * FROM customers WHERE customer_id = ? LIMIT 1");
    $customer_stmt->execute([$customer_id]);
    $customer = $customer_stmt->fetch(PDO::FETCH_ASSOC);
}

$active_loans = array_filter($loans, function($l) { return strtolower($l['status'] ?? '') !== 'rejected'; });
$total_borrowed = array_sum(array_column($active_loans, 'loan_amount'));

// Identify form fee payments: only the first (by payment_date) with principal_amount=0 and interest_amount=0 per loan
$form_fee_ids = [];
$seen_loans = [];
foreach ($payment_history as $p) {
    $is_form_fee = floatval($p['principal_amount']) == 0 && floatval($p['interest_amount']) == 0 && floatval($p['payment_amount']) > 0;
    if ($is_form_fee && !in_array($p['loan_id'], $seen_loans)) {
        $form_fee_ids[] = $p['payment_id'];
        $seen_loans[] = $p['loan_id'];
    }
}
// All other payments are normal repayments
$loan_payments_only = array_filter($payment_history, function($p) use ($form_fee_ids) {
    return (floatval($p['principal_amount']) > 0 || floatval($p['interest_amount']) > 0 || !in_array($p['payment_id'], $form_fee_ids));
});
$total_paid = !empty($loan_payments_only) ? array_sum(array_column($loan_payments_only, 'payment_amount')) : 0;

$payback_total = 0;
try {
    if (!empty($active_loans) && function_exists('tableExists') && tableExists('loan_schedule')) {
        $loan_ids = array_column($active_loans, 'loan_id');
        $placeholders = implode(',', array_fill(0, count($loan_ids), '?'));
        $stmt = $pdo->prepare("SELECT SUM(total_amount) FROM loan_schedule WHERE loan_id IN ($placeholders)");
        $stmt->execute($loan_ids);
        $payback_total = floatval($stmt->fetchColumn() ?: 0);
    }
} catch (PDOException $e) {
    $payback_total = 0;
}
if ($payback_total <= 0) {
    foreach ($active_loans as $loan) {
        $payback_total += floatval($loan['loan_amount'] ?? 0) * (1 + floatval($loan['interest_rate'] ?? 0) / 100);
    }
}
$payment_rate = $payback_total > 0 ? ($total_paid / $payback_total) * 100 : 0;

// Officer: get loans for dropdown (officer's own + granted access)
$officer_loans_stmt = $pdo->prepare(
    "SELECT l.* FROM loans l 
     WHERE (l.officer_id = ? OR l.loan_id IN (SELECT loan_id FROM officer_loan_access WHERE officer_id = ?))
     AND l.customer_id = ?
     AND l.status IN ('pending','approved','disbursed','active','overdue','defaulted')
     ORDER BY l.created_at DESC"
);
$officer_loans_stmt->execute([$user_id, $user_id, $customer_id]);
$officer_loans = $officer_loans_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Account - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
    <?php include '../includes/theme_support.php'; ?>
    <style>
    .compact-stats-row {
        display: grid;
        grid-template-columns: repeat(5, minmax(140px, 1fr));
        gap: 16px;
        margin-bottom: var(--spacing-md);
    }
    .compact-stat-card {
        padding: 16px 10px !important;
        min-width: 0 !important;
        min-height: 90px !important;
                                                    <?php
                                                    // Officer-side logic: form fee is paid if any payment for this loan has principal_amount == 0, interest_amount == 0, payment_amount > 0
                                                    $form_fee_paid = false;
                                                    foreach ($payment_history as $p) {
                                                        if (
                                                            $p['loan_id'] == $loan['loan_id'] &&
                                                            floatval($p['principal_amount']) == 0 &&
                                                            floatval($p['interest_amount']) == 0 &&
                                                            floatval($p['payment_amount']) > 0
                                                        ) {
                                                            $form_fee_paid = true;
                                                            break;
                                                        }
                                                    }
                                                    ?>
                                                    <?php if ($form_fee_paid): ?>
                                                        <span class="btn btn-outline-secondary btn-sm" style="margin-left: 8px; cursor: default; opacity: 0.8; pointer-events: none;">
                                                            <i class="fas fa-check-circle"></i> Form Fee Paid
                                                        </span>
                                                    <?php else: ?>
                                                        <button type="button" class="btn btn-warning btn-sm" onclick="openFormFeeModal(<?php echo $loan['loan_id']; ?>, <?php echo $loan['loan_amount']; ?>);" title="Record Form Fee">
                                                            <i class="fas fa-receipt"></i> Record Form Fee
                                                        </button>
                                                    <?php endif; ?>
        font-weight: 700;
        margin-bottom: 2px !important;
    }
    .compact-stat-card h4 {
        font-size: 1.02rem !important;
        margin-bottom: 2px !important;
    }
    .compact-stat-card .muted {
        font-size: 0.85rem !important;
    }
    </style>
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
            <?php 
            if (!empty($fee_error)): ?>
                <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 12px 16px; border-radius: 4px; margin-bottom: var(--spacing-lg); display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-exclamation-circle" style="font-size: 1.25rem;"></i>
                    <div>
                        <strong>Error:</strong> <?php echo htmlspecialchars($fee_error); ?>
                    </div>
                    <button type="button" onclick="this.parentElement.style.display='none';" style="background: none; border: none; color: #721c24; font-size: 1.5rem; cursor: pointer; padding: 0; margin-left: auto;">&times;</button>
                </div>
            <?php endif; ?>
            <?php 
            if (isset($_SESSION['form_fee_success'])): ?>
                <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 12px 16px; border-radius: 4px; margin-bottom: var(--spacing-lg); display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-check-circle" style="font-size: 1.25rem;"></i>
                    <div>
                        <strong>Success!</strong> <?php echo htmlspecialchars($_SESSION['form_fee_success']); ?>
                    </div>
                    <button type="button" onclick="this.parentElement.style.display='none';" style="background: none; border: none; color: #155724; font-size: 1.5rem; cursor: pointer; padding: 0; margin-left: auto;">&times;</button>
                </div>
                <?php unset($_SESSION['form_fee_success']); ?>
            <?php endif; ?>
            <?php 
            if (isset($_SESSION['waive_success'])): ?>
                <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 12px 16px; border-radius: 4px; margin-bottom: var(--spacing-lg); display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-check-circle" style="font-size: 1.25rem;"></i>
                    <div>
                        <strong>Success!</strong> <?php echo htmlspecialchars($_SESSION['waive_success']); ?>
                    </div>
                    <button type="button" onclick="this.parentElement.style.display='none';" style="background: none; border: none; color: #155724; font-size: 1.5rem; cursor: pointer; padding: 0; margin-left: auto;">&times;</button>
                </div>
                <?php unset($_SESSION['waive_success']); ?>
            <?php endif; ?>
            <?php 
            if (isset($_SESSION['waive_error'])): ?>
                <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 12px 16px; border-radius: 4px; margin-bottom: var(--spacing-lg); display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-exclamation-circle" style="font-size: 1.25rem;"></i>
                    <div>
                        <strong>Error:</strong> <?php echo htmlspecialchars($_SESSION['waive_error']); ?>
                    </div>
                    <button type="button" onclick="this.parentElement.style.display='none';" style="background: none; border: none; color: #721c24; font-size: 1.5rem; cursor: pointer; padding: 0; margin-left: auto;">&times;</button>
                </div>
                <?php unset($_SESSION['waive_error']); ?>
            <?php endif; ?>
            <div class="page-header">
                <div>
                    <h1><?php echo htmlspecialchars($customer['customer_name']); ?></h1>
                    <p>Customer Account Details</p>
                </div>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <a href="customers.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Customers
                    </a>
                    <a href="edit_customer.php?id=<?php echo $customer_id; ?>" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                </div>
                <div class="card-body">
                    <div class="compact-stats-row">
                        <div class="stat-mini-card compact-stat-card">
                            <div class="mini-icon"><i class="fas fa-file-invoice-dollar"></i></div>
                            <h4>Total Loans</h4>
                            <div class="value"><?php echo number_format(count($loans)); ?></div>
                            <div class="muted">Loans for this customer</div>
                        </div>
                        <div class="stat-mini-card compact-stat-card">
                            <div class="mini-icon"><i class="fas fa-money-bill-wave"></i></div>
                            <h4>Total Borrowed</h4>
                            <div class="value"><?php echo formatCurrency($total_borrowed); ?></div>
                            <div class="muted">Cumulative amount borrowed</div>
                        </div>
                        <div class="stat-mini-card compact-stat-card">
                            <div class="mini-icon"><i class="fas fa-coins"></i></div>
                            <h4>Total Paid</h4>
                            <div class="value"><?php echo formatCurrency($total_paid); ?></div>
                            <div class="muted">Repayments received</div>
                        </div>
                        <div class="stat-mini-card compact-stat-card">
                            <div class="mini-icon"><i class="fas fa-balance-scale"></i></div>
                            <h4>Balance</h4>
                            <div class="value">
                                <?php 
                                // Sum dynamic overdue balance for all loans
                                $balance = 0;
                                foreach ($loans as $loan) {
                                    if (strtolower($loan['status']) === 'rejected') continue;
                                    $sched = getLoanNextExpectedAndRemaining($loan['loan_id']);
                                    $remaining = max(0, $sched['remaining_balance'] ?? 0);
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
                                    $overdue_interest = 0;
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
                                    $balance += $remaining + $overdue_interest;
                                }
                                echo formatCurrency($balance);
                                ?>
                            </div>
                            <div class="muted">Outstanding balance</div>
                        </div>
                        <div class="stat-mini-card compact-stat-card">
                            <div class="mini-icon"><i class="fas fa-percent"></i></div>
                            <h4>Payment Rate</h4>
                            <div class="value"><?php echo number_format($payment_rate,1); ?>%</div>
                            <div class="muted">Repayment performance</div>
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--spacing-lg);">
                        <div>
                            <label>Full Name</label>
                            <p style="margin-top: 0.5rem; font-weight: 600;"><?php echo htmlspecialchars($customer['customer_name']); ?></p>
                        </div>
                        <div>
                            <label>Email</label>
                            <p style="margin-top: 0.5rem; font-weight: 600;"><?php echo htmlspecialchars($customer['email'] ?? 'N/A'); ?></p>
                        </div>
                        <div>
                            <label>Phone</label>
                            <p style="margin-top: 0.5rem; font-weight: 600;"><?php echo htmlspecialchars($customer['phone'] ?? 'N/A'); ?></p>
                        </div>
                        <div>
                            <label>Address</label>
                            <p style="margin-top: 0.5rem; font-weight: 600;"><?php echo htmlspecialchars($customer['address'] ?? 'N/A'); ?></p>
                        </div>
                        <div>
                            <label>Occupation</label>
                            <p style="margin-top: 0.5rem; font-weight: 600;"><?php echo htmlspecialchars($customer['occupation'] ?? 'N/A'); ?></p>
                        </div>
                        <div>
                            <label>Employer</label>
                            <p style="margin-top: 0.5rem; font-weight: 600;"><?php echo htmlspecialchars($customer['employer'] ?? 'N/A'); ?></p>
                        </div>
                        <div>
                            <label>Monthly Income</label>
                            <p style="margin-top: 0.5rem; font-weight: 600;"><?php echo $customer['monthly_income'] ? formatCurrency($customer['monthly_income']) : 'N/A'; ?></p>
                        </div>
                        <div>
                            <label>National ID</label>
                            <p style="margin-top: 0.5rem; font-weight: 600;">
                                <?php
                                // Show full national id for admin
                                if (!empty($customer['national_id'])) {
                                    echo htmlspecialchars($customer['national_id']);
                                } else {
                                    echo 'N/A';
                                }
                                ?>
                            </p>
                        </div>
                        <div>
                            <label>Registration Date</label>
                            <p style="margin-top: 0.5rem; font-weight: 600;"><?php echo formatDate($customer['created_at'] ?? ''); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Officer: Loans Table -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-file-invoice-dollar"></i> Loans</h2>
                    <div style="margin-top:8px;">
                        <a href="add_loan.php?customer_id=<?php echo $customer_id; ?>" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus-circle"></i> New Loan
                        </a>
                    </div>
                </div>
                <div class="card-body" style="padding: 0;">
                    <?php if (empty($loans)): ?>
                        <p style="padding: var(--spacing-lg); text-align: center; color: var(--medium-gray);">
                            No loans found for this customer
                        </p>
                    <?php else: ?>
                        <table class="table payments-table">
                            <thead>
                                <tr>
                                    <th>Loan ID</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Balance</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($loans as $loan): ?>
                                    <tr>
                                        <td>#<?php echo $loan['loan_id']; ?></td>
                                        <td><?php echo formatCurrency($loan['loan_amount']); ?></td>
                                        <td><span class="status-badge status-<?php echo $loan['status']; ?>"><?php echo strtoupper($loan['status']); ?></span></td>
                                        <td>
                                            <?php
                                            // Only show balance for non-rejected loans
                                            if (strtolower($loan['status']) !== 'rejected') {
                                                // Use the same logic as admin/loans.php for overdue interest
                                                $sched = getLoanNextExpectedAndRemaining($loan['loan_id']);
                                                $remaining = max(0, $sched['remaining_balance'] ?? 0);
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
                                                $overdue_interest = 0;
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
                                                $total_due = $remaining + $overdue_interest;
                                                echo formatCurrency($total_due);
                                                if ($overdue_interest > 0) {
                                                    echo '<br><span style="color:#b00020;font-size:11px;">(Overdue interest: ' . formatCurrency($overdue_interest) . ')</span>';
                                                }
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php 
                                                $status = strtolower($loan['status']);
                                                // Officer-side logic: form fee is paid if any payment for this loan has principal_amount == 0, interest_amount == 0, payment_amount > 0
                                                $form_fee_paid = false;
                                                foreach ($payment_history as $p) {
                                                    if (
                                                        $p['loan_id'] == $loan['loan_id'] &&
                                                        floatval($p['principal_amount']) == 0 &&
                                                        floatval($p['interest_amount']) == 0 &&
                                                        floatval($p['payment_amount']) > 0
                                                    ) {
                                                        $form_fee_paid = true;
                                                        break;
                                                    }
                                                }
                                            ?>
                                            <div style="display: flex; gap: var(--spacing-xs); flex-wrap: wrap; align-items: center;">
                                                <?php if ($status === 'pending'): ?>
                                                    <a href="customer_account.php?id=<?php echo $customer_id; ?>&approve_loan=<?php echo $loan['loan_id']; ?>" class="btn btn-success btn-sm" onclick="return confirm('Approve this loan?');" title="Approve Loan">
                                                        <i class="fas fa-check"></i> Approve
                                                    </a>
                                                    <a href="customer_account.php?id=<?php echo $customer_id; ?>&reject_loan=<?php echo $loan['loan_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Reject this loan?');" title="Reject Loan">
                                                        <i class="fas fa-times"></i> Reject
                                                    </a>
                                                <?php elseif ($status === 'active' || $status === 'overdue'): ?>
                                                    <button type="button" class="btn btn-primary btn-sm" onclick="openEditLoanModal(<?php echo $loan['loan_id']; ?>)" title="Edit Loan">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </button>
                                            
                                                    <button type="button" class="btn btn-info btn-sm" onclick="openPlanModal(<?php echo $loan['loan_id']; ?>)">Plan</button>
                                                    
                                                    <?php if (!$form_fee_paid): ?>
                                                        <button type="button" class="btn btn-warning btn-sm" onclick="openFormFeeModal(<?php echo $loan['loan_id']; ?>, <?php echo $loan['loan_amount']; ?>);" title="Record Form Fee">
                                                            <i class="fas fa-receipt"></i> Record Form Fee
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="btn btn-outline-secondary btn-sm" style="cursor: default; opacity: 0.8; pointer-events: none;">
                                                            <i class="fas fa-check-circle"></i> Form Fee Paid
                                                        </span>
                                                    <?php endif; ?>
                                                    
                                                    <?php
                                                    // Calculate overdue interest for waiver button
                                                    $waive_overdue_interest = 0;
                                                    $waive_base_date = !empty($loan['disbursement_date']) ? $loan['disbursement_date'] : $loan['created_at'];
                                                    $waive_payback_date = null;
                                                    if (!empty($waive_base_date)) {
                                                        $waive_base = new DateTime($waive_base_date);
                                                        if (($loan['loan_term_type'] ?? '') === 'weeks' && !empty($loan['loan_term_weeks'])) {
                                                            $waive_base->modify('+' . intval($loan['loan_term_weeks']) . ' weeks');
                                                        } elseif (!empty($loan['loan_term_months'])) {
                                                            $waive_base->modify('+' . intval($loan['loan_term_months']) . ' months');
                                                        }
                                                        $waive_payback_date = $waive_base->format('Y-m-d');
                                                    }
                                                    $waive_today = new DateTime();
                                                    if ($waive_payback_date && strtolower($loan['status']) === 'overdue' && $waive_today > new DateTime($waive_payback_date)) {
                                                        $waive_principal = floatval($loan['loan_amount']);
                                                        $waive_rate = floatval($loan['interest_rate']);
                                                        $waive_term_type = $loan['loan_term_type'] ?? 'months';
                                                        $waive_term_length = ($waive_term_type === 'weeks') ? intval($loan['loan_term_weeks']) : intval($loan['loan_term_months']);
                                                        $waive_interval = ($waive_term_type === 'weeks') ? 'P' . $waive_term_length . 'W' : 'P' . $waive_term_length . 'M';
                                                        $waive_maturity = new DateTime($waive_payback_date);
                                                        $waive_periods = 0;
                                                        while ($waive_today > $waive_maturity) {
                                                            $waive_periods++;
                                                            $waive_maturity->add(new DateInterval($waive_interval));
                                                        }
                                                        if ($waive_periods > 0) {
                                                            $waive_overdue_interest = $waive_periods * ($waive_rate / 100) * $waive_principal;
                                                        }
                                                    }
                                                    
                                                    // Show waive button for ALL overdue loans
                                                    if (strtolower($loan['status']) === 'overdue'): ?>
                                                        <button type="button" class="btn btn-warning btn-sm" onclick="openWaiveModal(<?php echo $loan['loan_id']; ?>, <?php echo $waive_overdue_interest; ?>, '<?php echo formatCurrency($waive_overdue_interest); ?>');" title="Waive Overdue Interest">
                                                            <i class="fas fa-hand-holding-usd"></i> Waive
                                                        </button>
                                                    <?php endif; ?>
                                                <?php elseif ($status === 'completed' || $status === 'rejected'): ?>
                                                    <a href="customer_account.php?id=<?php echo $customer_id; ?>&delete_loan=<?php echo $loan['loan_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this loan? This action cannot be undone.');" title="Delete Loan">
                                                        <i class="fas fa-trash"></i> Delete
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Officer: Payment History -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-money-bill-wave"></i> Payment History</h2>
                </div>
                <div class="card-body" style="padding: 0;">
                    <?php if (empty($payment_history)): ?>
                        <p style="padding: var(--spacing-lg); text-align: center; color: var(--medium-gray);">No payments found for this customer</p>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Payment ID</th>
                                    <th>Loan ID</th>
                                    <th>Amount</th>
                                    <th>Expected</th>
                                    <th>Balance</th>
                                    <th>Form Fee</th>
                                    <th>Payment Date</th>
                                    <th>Method</th>
                                    <th>Received By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_amount = 0;
                                $total_principal = 0;
                                $total_interest = 0;
                                $total_form_fee = 0;
                                // Group payments by loan for historical balance calculation
                                $payments_by_loan = [];
                                foreach ($payment_history as $p) {
                                    $payments_by_loan[$p['loan_id']][] = $p;
                                }
                                foreach ($payments_by_loan as $loan_id => $loan_payments) {
                                    // Get expected payback for this loan
                                    $loan = null;
                                    foreach ($loans as $l) { if ($l['loan_id'] == $loan_id) { $loan = $l; break; } }
                                    if (!$loan) continue;
                                    // Calculate expected: principal + interest (simple interest)
                                    $principal = floatval($loan['loan_amount']);
                                    $rate = floatval($loan['interest_rate']);
                                    $term = 0;
                                    if (isset($loan['loan_term_type']) && $loan['loan_term_type'] === 'weeks') {
                                        $term = isset($loan['loan_term_weeks']) ? intval($loan['loan_term_weeks']) : 0;
                                    } else {
                                        $term = isset($loan['loan_term_months']) ? intval($loan['loan_term_months']) : 0;
                                    }
                                    $expected = $principal + ($principal * $rate / 100 * $term);
                                    // Sort payments oldest to newest for cumulative calculation
                                    usort($loan_payments, function($a, $b) {
                                        $ad = strtotime($a['payment_date']);
                                        $bd = strtotime($b['payment_date']);
                                        if ($ad === $bd) return $a['payment_id'] <=> $b['payment_id'];
                                        return $ad <=> $bd;
                                    });
                                    // Identify the first form fee payment for this loan
                                    $form_fee_id = null;
                                    foreach ($loan_payments as $p) {
                                        if (floatval($p['principal_amount']) == 0 && floatval($p['interest_amount']) == 0 && floatval($p['payment_amount']) > 0) {
                                            $form_fee_id = $p['payment_id'];
                                            break;
                                        }
                                    }
                                    $cumulative_paid = 0;
                                    foreach (array_reverse($loan_payments) as $payment) { // display newest first
                                        $is_form_fee = ($payment['payment_id'] == $form_fee_id);
                                        $form_fee_amount = $is_form_fee ? floatval($payment['payment_amount']) : 0;
                                        $total_amount += floatval($payment['payment_amount']);
                                        $total_principal += floatval($payment['principal_amount']);
                                        $total_interest += floatval($payment['interest_amount']);
                                        $total_form_fee += $form_fee_amount;
                                        // Calculate cumulative paid up to and including this payment (excluding form fee)
                                        $cumulative_paid = 0;
                                        foreach ($loan_payments as $p) {
                                            if (strtotime($p['payment_date']) > strtotime($payment['payment_date'])) continue;
                                            // Exclude form fee from paid
                                            $is_p_form_fee = (floatval($p['principal_amount']) == 0 && floatval($p['interest_amount']) == 0 && floatval($p['payment_amount']) > 0);
                                            if (!$is_p_form_fee) {
                                                $cumulative_paid += floatval($p['payment_amount']);
                                            }
                                            if ($p['payment_id'] == $payment['payment_id']) break;
                                        }
                                        // Overdue interest logic for historical balance
                                        $sched = getLoanNextExpectedAndRemaining($loan_id);
                                        $remaining = max(0, $sched['remaining_balance'] ?? 0);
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
                                        $overdue_interest = 0;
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
                                        $historical_balance = max(0, $expected - $cumulative_paid) + $overdue_interest;
                                ?>
                                    <tr>
                                        <td>#<?php echo $payment['payment_id']; ?></td>
                                        <td><a href="loans.php?view=<?php echo $payment['loan_id']; ?>">#<?php echo $payment['loan_id']; ?></a></td>
                                        <td><?php echo formatCurrency($payment['payment_amount']); ?></td>
                                        <td><?php echo formatCurrency($expected); ?></td>
                                        <td><?php echo formatCurrency($historical_balance); if ($overdue_interest > 0) { echo '<br><span style="color:#b00020;font-size:11px;">(Overdue interest: ' . formatCurrency($overdue_interest) . ')</span>'; } ?></td>
                                        <td><?php echo $is_form_fee ? formatCurrency($form_fee_amount) : '-'; ?></td>
                                        <td><?php echo formatDate($payment['payment_date']); ?></td>
                                        <td><?php echo htmlspecialchars(str_replace('_', ' ', $payment['payment_method'])); ?></td>
                                        <td><?php echo htmlspecialchars($payment['received_by_name'] ?? 'System'); ?></td>
                                    </tr>
                                <?php }} ?>
                                <tr style="background: var(--light-gray); font-weight: 600; border-top: 2px solid var(--border-light);">
                                    <td colspan="2" style="text-align: right;"><strong>TOTAL:</strong></td>
                                    <td><?php echo formatCurrency($total_amount); ?></td>
                                    <td><?php echo formatCurrency($total_principal + $total_interest); ?></td>
                                    <td><?php echo formatCurrency(max(0, ($total_principal + $total_interest) - $total_amount)); ?></td>
                                    <td><?php echo formatCurrency($total_form_fee); ?></td>
                                    <td colspan="3"></td>
                                </tr>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Officer: Documents -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-folder-open"></i> Uploaded Documents</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($documents)): ?>
                        <p style="padding: var(--spacing-lg); text-align: center; color: var(--medium-gray);">No documents uploaded</p>
                    <?php else: ?>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: var(--spacing-md);">
                            <?php foreach ($documents as $doc): ?>
                                <div style="background: var(--light-gray); padding: var(--spacing-md); border-radius: var(--radius-md);">
                                    <div style="display:flex; justify-content:space-between; align-items:center; gap: var(--spacing-sm);">
                                        <div>
                                            <strong><?php echo htmlspecialchars($doc['title'] ?? $doc['document_name'] ?? $doc['file_name']); ?></strong>
                                            <div style="font-size: 0.85rem; color: var(--medium-gray);">Uploaded: <?php echo formatDate($doc['created_at']); ?></div>
                                            <?php if (!empty($doc['description'])): ?>
                                                <div style="margin-top:6px; font-size:0.85rem; color:var(--dark-gray); font-style:italic;">
                                                    <?php echo nl2br(htmlspecialchars($doc['description'])); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div style="display: flex; gap: 8px;">
                                            <a href="../view_file.php?path=<?php echo urlencode($doc['file_path']); ?>" class="btn btn-outline btn-sm" target="_blank">View</a>
                                            
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Officer: Form Fee Modal -->
            <div id="formFeeModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2><i class="fas fa-receipt"></i> Record Form Fee Payment</h2>
                        <button type="button" class="modal-close" onclick="closeFormFeeModal()">✕</button>
                    </div>
                    <div class="modal-body">
                        <form id="formFeeForm" method="POST">
                            <input type="hidden" name="action" value="record_form_fee">
                            <input type="hidden" name="customer_id" value="<?php echo $customer_id; ?>">
                            <input type="hidden" id="formFeeLoanId" name="loan_id">
                            <div class="form-group">
                                <label for="formFeeAmount">Amount (UGX) <span style="color: var(--error-red);">*</span></label>
                                <input type="number" id="formFeeAmount" name="amount" step="1" required 
                                       class="form-control"
                                       placeholder="Suggested amount will appear">
                            </div>
                            <div class="form-group">
                                <label for="formFeeMethod">Payment Method <span style="color: var(--error-red);">*</span></label>
                                <select id="formFeeMethod" name="method" required class="form-control">
                                    <option value="">-- Select Method --</option>
                                    <option value="cash">Cash</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="mobile_money">Mobile Money</option>
                                    <option value="check">Check</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="formFeeReference">Reference/Receipt Number</label>
                                <input type="text" id="formFeeReference" name="reference" class="form-control"
                                       placeholder="e.g., Receipt number, transaction ID">
                            </div>
                            <div class="form-group">
                                <label for="formFeeNotes">Notes</label>
                                <textarea id="formFeeNotes" name="notes" rows="3" class="form-control"
                                          placeholder="Additional notes about this payment..."></textarea>
                            </div>
                            <div class="modal-footer">
                                <button type="button" onclick="closeFormFeeModal()" class="btn btn-outline">Cancel</button>
                                <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Record Payment</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- Plan Modal -->
            <div id="planModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2><i class="fas fa-calendar-alt"></i> Generate Payment Plan</h2>
                        <button type="button" class="modal-close" onclick="closePlanModal()">✕</button>
                    </div>
                    <div class="modal-body">
                        <form id="planForm" method="GET" action="../export_payment_plan.php" target="_blank">
                            <input type="hidden" name="loan_id" id="planLoanId">
                            <div class="form-group">
                                <label for="interval_type">Payment Interval</label>
                                <select name="interval_type" id="interval_type" class="form-control" required onchange="toggleCustomDays()">
                                    <option value="daily">Daily</option>
                                    <option value="weekly">Weekly</option>
                                    <option value="fortnight">Fortnight</option>
                                    <option value="custom">Custom Days</option>
                                </select>
                            </div>
                            <div class="form-group" id="customDaysGroup" style="display:none;">
                                <label for="custom_days">Custom Interval (days)</label>
                                <input type="number" name="custom_days" id="custom_days" class="form-control" min="1">
                            </div>
                            <div class="modal-footer">
                                <button type="button" onclick="closePlanModal()" class="btn btn-outline">Cancel</button>
                                <button type="submit" class="btn btn-success"><i class="fas fa-download"></i> Download PDF</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- Waive Interest Modal -->
            <!-- Waive / Forgive Interest Modal -->
            <div id="waiveModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header" style="background: linear-gradient(135deg, #0a1f35 0%, #0d2a45 100%); border-bottom: none;">
                        <h2 style="color:#fff;"><i class="fas fa-hand-holding-heart"></i> Forgive Overdue Interest</h2>
                        <button type="button" class="modal-close" onclick="closeWaiveModal()" style="color:#fff;">✕</button>
                    </div>
                    <div class="modal-body">
                        <form id="waiveForm" method="POST">
                            <input type="hidden" name="action" value="waive_interest">
                            <input type="hidden" name="customer_id" value="<?php echo $customer_id; ?>">
                            <input type="hidden" name="loan_id" id="waiveLoanId">

                            <!-- Info banner -->
                            <div style="background:#d1ecf1; border:1px solid #bee5eb; border-radius:8px; padding:14px 16px; margin-bottom:18px;">
                                <p style="margin:0 0 6px; font-size:.92rem; color:#0c5460;">
                                    <i class="fas fa-info-circle"></i>
                                    <strong>Loan:</strong> <span id="waiveLoanIdDisplay" style="font-weight:700;"></span>
                                    &nbsp;&nbsp;|&nbsp;&nbsp;
                                    <strong>Accumulated Overdue Interest:</strong>
                                    <span id="waiveCalculatedInterestDisplay" style="font-weight:700; color:#b00020;"></span>
                                </p>
                                <p style="margin:0; font-size:.85rem; color:#0c5460;">
                                    You can forgive all or part of this interest. The forgiven amount will be deducted from the customer's outstanding balance immediately.
                                </p>
                            </div>

                            <!-- Quick-select buttons -->
                            <div class="form-group">
                                <label>Forgive Amount</label>
                                <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:8px;">
                                    <button type="button" class="btn btn-outline btn-sm" id="waiveBtnFull" onclick="waiveSetFull()">
                                        <i class="fas fa-check-double"></i> Full Amount
                                    </button>
                                    <button type="button" class="btn btn-outline btn-sm" onclick="waiveSetHalf()">
                                        <i class="fas fa-adjust"></i> Half
                                    </button>
                                    <button type="button" class="btn btn-outline btn-sm" onclick="waiveSetCustom()">
                                        <i class="fas fa-pencil-alt"></i> Custom
                                    </button>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text">UGX</span>
                                    <input type="number" name="waive_amount" id="waiveAmountInput"
                                           class="form-control" min="0.01" step="0.01" required
                                           placeholder="Enter amount to forgive">
                                </div>
                                <small class="form-text text-muted" style="margin-top:5px;">
                                    Enter a custom amount, or use the buttons above. Cannot exceed the total overdue interest.
                                </small>
                            </div>

                            <div class="form-group">
                                <label for="waiveReason">Reason for Forgiveness <span style="color:var(--error-red);">*</span></label>
                                <select name="reason" id="waiveReason" class="form-control" required>
                                    <option value="">Select a reason...</option>
                                    <option value="financial_hardship">Customer Financial Hardship</option>
                                    <option value="good_payment_history">Reward — Good Payment History</option>
                                    <option value="administrative_error">Administrative / System Error</option>
                                    <option value="customer_relationship">Long-term Customer Appreciation</option>
                                    <option value="partial_payment">Partial Payment Arrangement</option>
                                    <option value="management_approval">Management Approval</option>
                                    <option value="other">Other Reason</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="waiveNotes">Additional Notes</label>
                                <textarea name="notes" id="waiveNotes" rows="3" class="form-control"
                                          placeholder="Describe the circumstances for forgiving this interest..."></textarea>
                            </div>

                            <!-- Live warning -->
                            <div id="waiveSummaryBox" style="background:#d4edda; border:1px solid #c3e6cb; border-radius:8px; padding:12px 16px; margin-bottom:4px;">
                                <p style="margin:0; color:#155724; font-size:.92rem;">
                                    <i class="fas fa-check-circle"></i>
                                    Forgiving <strong id="waiveSummaryAmount">—</strong> of overdue interest.
                                    The customer's balance will be reduced by this amount.
                                </p>
                            </div>

                            <div class="modal-footer">
                                <button type="button" onclick="closeWaiveModal()" class="btn btn-outline">Cancel</button>
                                <button type="submit" class="btn btn-success"
                                        onclick="return confirm('Forgive ' + document.getElementById(\'waiveSummaryAmount\').textContent + ' of overdue interest? This cannot be undone.')">
                                    <i class="fas fa-hand-holding-heart"></i> Forgive Interest
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <style>
                .modal {
                    position: fixed;
                    z-index: 2000;
                    inset: 0;
                    background-color: rgba(0, 0, 0, 0.7);
                    display: none;
                    align-items: center;
                    justify-content: center;
                    padding: 20px;
                    box-sizing: border-box;
                }
                .modal.show {
                    display: flex;
                }
                .modal-content {
                    background-color: var(--card-bg, var(--white));
                    border-radius: var(--radius-lg);
                    width: 100%;
                    max-width: 680px;
                    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.35);
                    display: flex;
                    flex-direction: column;
                    overflow: hidden;
                    max-height: calc(100vh - 40px);
                    box-sizing: border-box;
                    border: 1px solid var(--border-color);
                }
                .modal-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    padding: 18px 22px;
                    border-bottom: 1px solid var(--border-color);
                    flex: 0 0 auto;
                    gap: 20px;
                }
                .modal-header h2 { margin: 0; font-size: 1.4rem; color: var(--text-color); flex: 1; }
                .modal-close { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-color); padding: 0 8px; flex-shrink: 0; }
                .modal-body { padding: 20px 22px; overflow: auto; flex: 1 1 auto; }
                .modal-footer {
                    display: flex;
                    gap: 12px;
                    justify-content: flex-end;
                    padding: 14px 22px;
                    border-top: 1px solid var(--border-color);
                    background: transparent;
                    flex: 0 0 auto;
                }
                .modal-body::after { content: ""; display: block; height: 8px; }
                @media (max-height: 500px) {
                    .modal-content { max-width: 95%; max-height: calc(100vh - 20px); }
                }
            </style>
            <script>
                function openFormFeeModal(loanId, loanAmount) {
                    document.getElementById('formFeeLoanId').value = loanId;
                    let suggestedFee = loanAmount > 500000 ? 20000 : 10000;
                    document.getElementById('formFeeAmount').value = suggestedFee;
                    document.getElementById('formFeeModal').classList.add('show');
                }
                function closeFormFeeModal() {
                    document.getElementById('formFeeModal').classList.remove('show');
                    document.getElementById('formFeeForm').reset();
                }
                document.getElementById('formFeeModal').addEventListener('click', function(e) {
                    if (e.target === this) closeFormFeeModal();
                });
                function openPlanModal(loanId) {
                    document.getElementById('planLoanId').value = loanId;
                    document.getElementById('planModal').classList.add('show');
                }
                function closePlanModal() {
                    document.getElementById('planModal').classList.remove('show');
                }
                function toggleCustomDays() {
                    var interval = document.getElementById('interval_type').value;
                    document.getElementById('customDaysGroup').style.display = (interval === 'custom') ? '' : 'none';
                }
                document.getElementById('planModal').addEventListener('click', function(e) {
                    if (e.target === this) closePlanModal();
                });
                
                // ── Waive / Forgive Interest Modal ──────────────────────────
                var _waiveMax = 0;

                function fmtUGX(n) {
                    return 'UGX ' + Number(n).toLocaleString('en-UG', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                }

                function waiveUpdateSummary() {
                    var v = parseFloat(document.getElementById('waiveAmountInput').value) || 0;
                    document.getElementById('waiveSummaryAmount').textContent = fmtUGX(v);
                }

                function waiveSetFull()   { document.getElementById('waiveAmountInput').value = _waiveMax.toFixed(2); waiveUpdateSummary(); }
                function waiveSetHalf()   { document.getElementById('waiveAmountInput').value = (_waiveMax / 2).toFixed(2); waiveUpdateSummary(); }
                function waiveSetCustom() { document.getElementById('waiveAmountInput').focus(); }

                function openWaiveModal(loanId, interestAmount, formattedAmount) {
                    _waiveMax = parseFloat(interestAmount) || 0;

                    document.getElementById('waiveLoanId').value = loanId;
                    document.getElementById('waiveLoanIdDisplay').textContent = '#' + loanId;
                    document.getElementById('waiveCalculatedInterestDisplay').textContent =
                        _waiveMax > 0 ? formattedAmount : 'None calculated yet';

                    // Default to full forgiveness
                    document.getElementById('waiveAmountInput').value = _waiveMax > 0 ? _waiveMax.toFixed(2) : '';
                    document.getElementById('waiveAmountInput').max = _waiveMax > 0 ? _waiveMax : '';
                    waiveUpdateSummary();

                    document.getElementById('waiveForm').reset();
                    // restore after reset
                    document.getElementById('waiveLoanId').value = loanId;
                    document.getElementById('waiveAmountInput').value = _waiveMax > 0 ? _waiveMax.toFixed(2) : '';
                    waiveUpdateSummary();

                    document.getElementById('waiveAmountInput').addEventListener('input', waiveUpdateSummary);
                    document.getElementById('waiveModal').classList.add('show');
                }

                function closeWaiveModal() {
                    document.getElementById('waiveModal').classList.remove('show');
                    document.getElementById('waiveForm').reset();
                }

                document.getElementById('waiveModal').addEventListener('click', function(e) {
                    if (e.target === this) closeWaiveModal();
                });

                // ── Edit Loan Modal ─────────────────────────────────────────
                function openEditLoanModal(loanId) {
                    const modal = document.getElementById('editLoanModal');
                    const content = document.getElementById('editLoanModalContent');
                    content.innerHTML = '<div class="modal-body text-center p-5"><i class="fas fa-spinner fa-spin fa-2x mb-3"></i><p>Loading loan details...</p></div>';
                    modal.classList.add('show');
                    
                    fetch('edit_loan.php?id=' + loanId + '&modal=1')
                        .then(response => response.text())
                        .then(html => {
                            content.innerHTML = html;
                        })
                        .catch(err => {
                            content.innerHTML = '<div class="modal-header"><h5 class="modal-title">Error</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="alert alert-danger">Failed to load loan details. Please try again.</div></div>';
                        });
                }

                function closeEditLoanModal() {
                    document.getElementById('editLoanModal').classList.remove('show');
                }
                
                // Add event listener for click outside to close for Edit Loan modal
                document.addEventListener('DOMContentLoaded', function() {
                    const elModal = document.getElementById('editLoanModal');
                    if (elModal) {
                        elModal.addEventListener('click', function(e) {
                            if (e.target === this) closeEditLoanModal();
                        });
                    }
                });
            </script>

            <!-- Edit Loan Modal HTML -->
            <div id="editLoanModal" class="modal">
                <div class="modal-content" style="max-width: 500px; transform: translateY(0);">
                    <div id="editLoanModalContent">
                        <!-- Content loaded via AJAX -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>