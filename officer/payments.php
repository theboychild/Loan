
<?php
session_start();
require_once '../config.php';
require_once '../functions.php';


requireAdminOrOfficer();
$user_id = $_SESSION['user_id'] ?? null;

// --- Payment Recording Handler ---
$success = false;
$success_message = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_payment'])) {
    $loan_id = intval($_POST['loan_id'] ?? 0);
    $payment_amount = floatval($_POST['payment_amount'] ?? 0);
    $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
    $payment_method = $_POST['payment_method'] ?? '';
    $transaction_reference = trim($_POST['transaction_reference'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    // Basic validation
    if ($loan_id <= 0) {
        $errors[] = 'Please select a valid loan.';
    }
    if ($payment_amount <= 0) {
        $errors[] = 'Payment amount must be greater than zero.';
    }
    if (empty($payment_date)) {
        $errors[] = 'Payment date is required.';
    }
    if (empty($payment_method)) {
        $errors[] = 'Payment method is required.';
    }
    
    // Validate payment date (allow backdating but with reasonable limits)
    $payment_date_obj = new DateTime($payment_date);
    $today = new DateTime();
    $min_allowed_date = new DateTime();
    $min_allowed_date->modify('-8 years'); // Allow 8 years backdating
    
    if ($payment_date_obj > $today) {
        $errors[] = 'Payment date cannot be in the future.';
    }
    if ($payment_date_obj < $min_allowed_date) {
        $errors[] = 'Payment date cannot be more than 8 years in the past.';
    }

    if (empty($errors)) {
        $result = recordLoanPayment($loan_id, $payment_amount, $payment_date, $payment_method, $transaction_reference, $user_id, $notes);
        if (!empty($result['success'])) {
            $success = true;
            $success_message = $result['message'] ?? 'Payment recorded successfully.';
        } else {
            $errors[] = $result['message'] ?? 'Failed to record payment.';
        }
    }
}

// Get filter parameters
$loan_id_filter = $_GET['loan_id'] ?? '';
$date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-8 years')); // Default to 8 years ago
$date_to = $_GET['date_to'] ?? date('Y-m-d'); // Default to today

// Build query - show all payments to all users

// Only show payments received by this officer
$where = "lp.payment_date BETWEEN ? AND ? AND lp.received_by = ?";
$params = [$date_from, $date_to, $user_id];

if (!empty($loan_id_filter)) {
    $where .= " AND lp.loan_id = ?";
    $params[] = intval($loan_id_filter);
}

$sql = "
    SELECT lp.*, l.loan_id, l.loan_amount, l.status AS loan_status, c.customer_name, c.phone, u.username as received_by_name
    FROM loan_payments lp
    LEFT JOIN loans l ON lp.loan_id = l.loan_id
    LEFT JOIN customers c ON l.customer_id = c.customer_id
    LEFT JOIN users u ON lp.received_by = u.user_id
    WHERE $where
    ORDER BY lp.payment_date DESC, lp.created_at DESC
    LIMIT 200
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get active loans with outstanding balances for the payment form (include granted-access loans)

// Use the same SQL query as loans.php to get loans
$where = "1=1";
$params = [];

if (!is_null($user_id)) {
    $where .= " AND (
        l.officer_id = ?
        OR l.loan_id IN (SELECT loan_id FROM officer_loan_access WHERE officer_id = ?)
    )";
    $params = [$user_id, $user_id];
}

$sql = "
    SELECT l.*, c.customer_name, c.phone, c.email, u.username as officer_name,
           COALESCE(SUM(lp.payment_amount), 0) as total_paid,
           (l.loan_amount + (l.loan_amount * l.interest_rate / 100 * CASE 
               WHEN l.loan_term_type = 'weeks' THEN COALESCE(l.loan_term_weeks, 0)
               ELSE COALESCE(l.loan_term_months, 0)
           END)) as total_due,
           CONCAT(COALESCE(l.loan_term_months, 0), ' months') as term_display,
           (SELECT MIN(ls.due_date) 
            FROM loan_schedule ls 
            WHERE ls.loan_id = l.loan_id 
            AND ls.status != 'paid' 
            AND ls.due_date < CURDATE()) as next_overdue_date
    FROM loans l
    LEFT JOIN customers c ON l.customer_id = c.customer_id
    LEFT JOIN users u ON l.officer_id = u.user_id
    LEFT JOIN loan_payments lp ON l.loan_id = lp.loan_id
    WHERE $where
    GROUP BY l.loan_id
    ORDER BY l.created_at DESC
    LIMIT 100
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$active_loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals (all payments visible to all users)
$total_collected = !empty($payments) ? array_sum(array_column($payments, 'payment_amount')) : 0;
$total_principal = !empty($payments) ? array_sum(array_column($payments, 'principal_amount')) : 0;
$total_interest = !empty($payments) ? array_sum(array_column($payments, 'interest_amount')) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Payments - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <?php include '../includes/theme_support.php'; ?>
</head>
<body class="theme-<?php echo $current_theme; ?>">
    <div class="admin-container">
        <?php 
        $user_type = $is_admin ? 'admin' : 'officer';
        $app_name = APP_NAME;
        $app_version = APP_VERSION;
        $base_path = '../';
        include '../includes/sidebar_template.php'; 
        ?>
        
        <div class="admin-main">
            
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-money-bill-wave"></i> Payments Management</h1>
                    <p>Record and track loan payments</p>
                </div>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <p><?php echo htmlspecialchars($success_message); ?></p>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <div>
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo htmlspecialchars($error); ?></p>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-chart-line"></i> Payment Summary</h2>
                </div>
                <div class="card-body">
                    <div class="stats-row stats-grid-4col">
                        <div class="stat-mini-card">
                            <div class="mini-icon"><i class="fas fa-wallet"></i></div>
                            <h4>Total Collected</h4>
                            <div class="value"><?php echo formatCurrency($total_collected); ?></div>
                            <div class="muted">Sum of payments in selected date range</div>
                        </div>
                        <div class="stat-mini-card">
                            <div class="mini-icon"><i class="fas fa-coins"></i></div>
                            <h4>Principal Collected</h4>
                            <div class="value"><?php echo formatCurrency($total_principal); ?></div>
                            <div class="muted">Portion applied to principal</div>
                        </div>
                        <div class="stat-mini-card">
                            <div class="mini-icon"><i class="fas fa-percentage"></i></div>
                            <h4>Interest Collected</h4>
                            <div class="value"><?php echo formatCurrency($total_interest); ?></div>
                            <div class="muted">Portion applied to interest</div>
                        </div>
                        <div class="stat-mini-card">
                            <div class="mini-icon"><i class="fas fa-list-ol"></i></div>
                            <h4>Total Payments</h4>
                            <div class="value"><?php echo count($payments); ?></div>
                            <div class="muted">Number of payments listed below</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="payment-form-section">
                <h2 style="margin-bottom: var(--spacing-lg); color: var(--primary-blue);">
                    <i class="fas fa-plus-circle"></i> Record New Payment
                </h2>
                <form method="POST" class="form-row" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
                    <input type="hidden" name="record_payment" value="1">
                    <div class="form-group">
                        <label for="loan_id">Loan *</label>
                        <select name="loan_id" id="loan_id" class="form-control" required>
                            <option value="">Select Loan</option>
                            <?php foreach ($active_loans as $loan): ?>
                                <?php 
                                    // Replicate the EXACT balance calculation from loans.php
                                    $sched = getLoanNextExpectedAndRemaining($loan['loan_id']);
                                    $remaining = max(0, $sched['remaining_balance'] ?? 0);
                                    
                                    // Handle rejected loans (show 0 balance)
                                    $status_raw = strtolower($loan['status'] ?? '');
                                    if ($status_raw === 'rejected') {
                                        $balance = 0;
                                    } else {
                                        // Calculate overdue interest exactly like loans.php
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
                                        if ($payback_date && $loan['status'] === 'overdue' && $today > new DateTime($payback_date)) {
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
                                        $balance = $total_due;
                                    }
                                    
                                    if ($balance <= 0) continue;
                                ?>
                                <option value="<?php echo $loan['loan_id']; ?>">
                                    #<?php echo $loan['loan_id']; ?> - <?php echo htmlspecialchars($loan['customer_name']); ?> (Balance: <?php echo formatCurrency($balance); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="payment_amount">Payment Amount (UGX) *</label>
                        <input type="number" name="payment_amount" id="payment_amount" class="form-control" min="0.01" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label for="payment_date">Payment Date *</label>
                        <input type="date" name="payment_date" id="payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        <small class="form-text text-muted"></small>
                    </div>
                    <div class="form-group">
                        <label for="payment_method">Payment Method *</label>
                        <select name="payment_method" id="payment_method" class="form-control" required>
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="transaction_reference">Transaction Reference</label>
                        <input type="text" name="transaction_reference" id="transaction_reference" class="form-control" placeholder="Optional">
                    </div>
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea name="notes" id="notes" class="form-control" rows="2" placeholder="Optional notes"></textarea>
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="button" class="btn btn-primary" onclick="confirmLoanPayment()">
                            <i class="fas fa-save"></i> Record Payment
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Custom Confirmation Popup -->
            <div id="customConfirmPopup" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; justify-content: center; align-items: center;">
                <div style="background: white; border-radius: 8px; padding: 0; max-width: 500px; width: 90%; box-shadow: 0 4px 20px rgba(0,0,0,0.3); animation: popupSlideIn 0.3s ease-out;">
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px 8px 0 0;">
                        <h3 style="margin: 0; font-size: 18px; display: flex; align-items: center;">
                            <i class="fas fa-exclamation-triangle" style="margin-right: 10px;"></i>
                            Confirm Payment Recording
                        </h3>
                    </div>
                    <div style="padding: 20px;">
                        <p style="margin: 0 0 15px 0; color: #333; font-weight: 500;">Are you sure you want to record this payment?</p>
                        <div id="popupDetails" style="background: #f8f9fa; padding: 15px; border-radius: 6px; margin-bottom: 20px; font-size: 14px;">
                            <!-- Details will be populated here -->
                        </div>
                        <div style="display: flex; gap: 10px; justify-content: flex-end;">
                            <button onclick="closeCustomPopup()" style="background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-size: 14px;">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                            <button onclick="confirmCustomPopup()" style="background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-size: 14px;">
                                <i class="fas fa-check"></i> Confirm Payment
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <style>
                @keyframes popupSlideIn {
                    from {
                        opacity: 0;
                        transform: scale(0.8) translateY(-20px);
                    }
                    to {
                        opacity: 1;
                        transform: scale(1) translateY(0);
                    }
                }
            </style>
            
            <div class="filter-section">
                <form method="GET" class="filter-form" style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
                    <div class="form-group" style="flex:0 0 220px;">
                        <label for="loan_id">Loan ID</label>
                        <input type="number" name="loan_id" id="loan_id" class="form-control" placeholder="Filter by loan ID" value="<?php echo htmlspecialchars($loan_id_filter); ?>">
                    </div>
                    <div class="form-group" style="flex:0 0 180px;">
                        <label for="date_from">From Date</label>
                        <input type="date" name="date_from" id="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>" required>
                    </div>
                    <div class="form-group" style="flex:0 0 180px;">
                        <label for="date_to">To Date</label>
                        <input type="date" name="date_to" id="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>" required>
                    </div>
                    <div class="form-group" style="flex:0 0 auto;">
                        <label style="visibility:hidden;">&nbsp;</label>
                        <button type="submit" class="btn btn-primary" style="height:40px; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="payments-table">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Loan ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Expected</th>
                            <th>Balance</th>
                            <th>Payment Date</th>
                            <th>Method</th>
                            <th>Received By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: var(--spacing-2xl); color: var(--medium-gray);">
                                    <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: var(--spacing-md); opacity: 0.3;"></i>
                                    <p>No payments found</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php
                            // Group payments by loan for historical balance calculation
                            $payments_by_loan = [];
                            foreach ($payments as $p) {
                                $payments_by_loan[$p['loan_id']][] = $p;
                            }
                            foreach ($payments_by_loan as $loan_id => $loan_payments) {
                                // Get expected payback for this loan
                                $loan = null;
                                foreach ($active_loans as $l) { if ($l['loan_id'] == $loan_id) { $loan = $l; break; } }
                                if (!$loan) {
                                    // fallback: get from first payment
                                    $l = $loan_payments[0];
                                    $expected = $l['loan_amount'] + ($l['loan_amount'] * $l['interest_rate'] / 100 *
                                        (isset($l['loan_term_type']) && $l['loan_term_type'] === 'weeks'
                                            ? (isset($l['loan_term_weeks']) ? $l['loan_term_weeks'] : 0)
                                            : (isset($l['loan_term_months']) ? $l['loan_term_months'] : 0)
                                        )
                                    );
                                } else {
                                    $expected = $loan['total_due'];
                                }
                                // Get all payments for this loan, oldest to newest
                                usort($loan_payments, function($a, $b) {
                                    return strtotime($a['payment_date']) <=> strtotime($b['payment_date']);
                                });
                                $form_fee_found = false;
                                $cumulative_paid = 0;
                                foreach (array_reverse($loan_payments) as $payment) { // display newest first
                                    $is_overdue = isset($payment['loan_status']) && strtolower($payment['loan_status']) === 'overdue';
                                    $is_form_fee = false;
                                    if (!$form_fee_found && floatval($payment['principal_amount']) == 0 && floatval($payment['interest_amount']) == 0 && floatval($payment['payment_amount']) > 0) {
                                        $is_form_fee = true;
                                        $form_fee_found = true;
                                    }
                                    // Calculate cumulative paid up to and including this payment (excluding form fee)
                                    $cumulative_paid = 0;
                                    $ff_found = false;
                                    foreach ($loan_payments as $p) {
                                        if (strtotime($p['payment_date']) > strtotime($payment['payment_date'])) continue;
                                        if (!$ff_found && floatval($p['principal_amount']) == 0 && floatval($p['interest_amount']) == 0 && floatval($p['payment_amount']) > 0) {
                                            $ff_found = true;
                                            continue;
                                        }
                                        $cumulative_paid += floatval($p['payment_amount']);
                                        if ($p['payment_id'] == $payment['payment_id']) break;
                                    }
                                    // Fetch full loan record for this payment
                                    $loan_stmt = $pdo->prepare("SELECT * FROM loans WHERE loan_id = ? LIMIT 1");
                                    $loan_stmt->execute([$payment['loan_id']]);
                                    $loan = $loan_stmt->fetch(PDO::FETCH_ASSOC);
                                    $sched = getLoanNextExpectedAndRemaining($payment['loan_id']);
                                    $remaining = max(0, $sched['remaining_balance'] ?? 0);
                                    $status_raw = strtolower($loan['status'] ?? $payment['loan_status'] ?? '');
                                    // Overdue logic (copied from admin side)
                                    $base_date = !empty($loan['disbursement_date']) ? $loan['disbursement_date'] : $loan['created_at'];
                                    $payback_date = null;
                                    if (!empty($base_date)) {
                                        $base = new DateTime($base_date);
                                        $term_type = $loan['loan_term_type'] ?? 'months';
                                        if ($term_type === 'weeks' && !empty($loan['loan_term_weeks'])) {
                                            $base->modify('+' . intval($loan['loan_term_weeks']) . ' weeks');
                                        } elseif (!empty($loan['loan_term_months'])) {
                                            $base->modify('+' . intval($loan['loan_term_months']) . ' months');
                                        }
                                        $payback_date = $base->format('Y-m-d');
                                    }
                                    $today = new DateTime();
                                    $overdue_interest = 0;
                                    if ($payback_date && $status_raw === 'overdue' && $today > new DateTime($payback_date)) {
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
                                    $historical_balance = $remaining + $overdue_interest;
                            ?>
                                <tr style="<?php echo $is_overdue ? 'background-color: #ffebee;' : ''; ?>">
                                    <td>#<?php echo $payment['payment_id']; ?></td>
                                    <td><a href="customer_account.php?id=<?php echo $payment['loan_id']; ?>" style="color: var(--primary-blue);">#<?php echo $payment['loan_id']; ?></a></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($payment['customer_name']); ?></strong><br>
                                        <small style="color: <?php echo $is_overdue ? '#b71c1c' : 'var(--medium-gray)'; ?>;"><?php echo htmlspecialchars($payment['phone']); ?></small>
                                    </td>
                                    <td><strong><?php echo formatCurrency($payment['payment_amount']); ?></strong></td>
                                    <td><?php echo formatCurrency($expected); ?></td>
                                    <td>
                                        <?php echo formatCurrency($historical_balance); ?>
                                        <?php if ($overdue_interest > 0) {
                                            echo '<br><span style="color:#b00020;font-size:11px;">(Overdue interest: ' . formatCurrency($overdue_interest) . ')</span>';
                                        } ?>
                                    </td>
                                    <td><?php echo formatDate($payment['payment_date']); ?></td>
                                    <td>
                                        <span style="text-transform: capitalize;"><?php echo str_replace('_', ' ', $payment['payment_method']); ?></span>
                                        <?php if ($payment['transaction_reference']): ?>
                                            <br><small style="color: var(--medium-gray);">Ref: <?php echo htmlspecialchars($payment['transaction_reference']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $payment['received_by_name'] ? htmlspecialchars($payment['received_by_name']) : 'System'; ?></td>
                                </tr>
                            <?php }} ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
        // Sidebar toggle functionality
        function toggleSidebar() {
            const container = document.querySelector('.admin-container');
            container.classList.toggle('sidebar-collapsed');
            localStorage.setItem('sidebarCollapsed', container.classList.contains('sidebar-collapsed'));
        }
        
        // Restore sidebar state on page load
        document.addEventListener('DOMContentLoaded', function() {
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (isCollapsed) {
                document.querySelector('.admin-container').classList.add('sidebar-collapsed');
            }
        });
        
        // Loan Payment confirmation functions
        function confirmLoanPayment() {
            const form = document.querySelector('form[method="POST"]');
            const loanSelect = form.querySelector('select[name="loan_id"]');
            const amountInput = form.querySelector('input[name="payment_amount"]');
            const dateInput = form.querySelector('input[name="payment_date"]');
            const methodSelect = form.querySelector('select[name="payment_method"]');
            const referenceInput = form.querySelector('input[name="transaction_reference"]');
            
            // Get selected loan text
            const selectedOption = loanSelect.options[loanSelect.selectedIndex];
            const loanText = selectedOption.text;
            
            // Format amount
            const amount = parseFloat(amountInput.value);
            const formattedAmount = amount > 0 ? formatCurrency(amount) : 'UGX 0';
            
            // Format date
            const paymentDate = dateInput.value ? new Date(dateInput.value).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            }) : 'Today';
            
            // Get payment method text
            const methodText = methodSelect.options[methodSelect.selectedIndex].text;
            
            // Populate popup details
            const detailsHtml = `
                <div style="margin-bottom: 8px;"><strong>Loan/Customer:</strong> ${loanText}</div>
                <div style="margin-bottom: 8px;"><strong>Amount:</strong> <span style="color: #28a745;">${formattedAmount}</span></div>
                <div style="margin-bottom: 8px;"><strong>Date:</strong> ${paymentDate}</div>
                <div style="margin-bottom: 8px;"><strong>Method:</strong> ${methodText}</div>
                <div style="margin-bottom: 0;"><strong>Reference:</strong> ${referenceInput.value || 'None'}</div>
            `;
            
            document.getElementById('popupDetails').innerHTML = detailsHtml;
            
            // Show custom popup
            document.getElementById('customConfirmPopup').style.display = 'flex';
        }
        
        function closeCustomPopup() {
            document.getElementById('customConfirmPopup').style.display = 'none';
        }
        
        function confirmCustomPopup() {
            closeCustomPopup();
            submitLoanPayment();
        }
        
        function submitLoanPayment() {
            const form = document.querySelector('form[method="POST"]');
            
            // Disable the original button to prevent double submission
            const originalBtn = document.querySelector('button[onclick="confirmLoanPayment()"]');
            if (originalBtn) {
                originalBtn.disabled = true;
                originalBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Processing...';
            }
            
            // Submit the form
            form.submit();
        }
        
        // Currency formatting function
        function formatCurrency(amount) {
            return 'UGX ' + amount.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }
    </script>
</body>
</html>
