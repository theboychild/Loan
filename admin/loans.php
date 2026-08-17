<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdminOrOfficer();

// --- Auto-backfill payback_date for loans with missing values ---
try {
    // Update loans with loan_term_months
    $stmt1 = $pdo->prepare("
        UPDATE loans
        SET payback_date = DATE_ADD(disbursement_date, INTERVAL loan_term_months MONTH)
        WHERE payback_date IS NULL
          AND loan_term_months IS NOT NULL
          AND disbursement_date IS NOT NULL
    ");
    $stmt1->execute();

    // Update loans with loan_term_weeks
    $stmt2 = $pdo->prepare("
        UPDATE loans
        SET payback_date = DATE_ADD(disbursement_date, INTERVAL loan_term_weeks WEEK)
        WHERE payback_date IS NULL
          AND loan_term_weeks IS NOT NULL
          AND disbursement_date IS NOT NULL
    ");
    $stmt2->execute();

    // Set payback_date to NULL for all rejected loans
    $stmt3 = $pdo->prepare("UPDATE loans SET payback_date = NULL WHERE status = 'rejected' AND payback_date IS NOT NULL");
    $stmt3->execute();
} catch (PDOException $e) {
    error_log('Payback date backfill error: ' . $e->getMessage());
}

$is_admin = isAdmin();
$user_id = $_SESSION['user_id'];
$base_path = $is_admin ? '' : '../';
$errors = [];
$success = false;
$success_message = '';

// Handle loan actions
if (isset($_GET['approve'])) {
    $loan_id = intval($_GET['approve']);
    $result = approveLoan($loan_id, $user_id);
    if ($result['success']) {
        $success = true;
        $success_message = "Loan #$loan_id approved successfully.";
    } else {
        $errors[] = $result['message'];
    }
}

if (isset($_GET['disburse'])) {
    $loan_id = intval($_GET['disburse']);
    $result = disburseLoan($loan_id, $user_id);
    if ($result['success']) {
        $success = true;
        $success_message = "Loan #$loan_id disbursed and activated successfully.";
    } else {
        $errors[] = $result['message'];
    }
}

if (isset($_GET['reject'])) {
    $loan_id = intval($_GET['reject']);
    $rejection_reason = $_GET['reason'] ?? 'Not specified';
    $result = rejectLoan($loan_id, $user_id, $rejection_reason);
    if ($result['success']) {
        $success = true;
        $success_message = "Loan #$loan_id rejected.";
    } else {
        $errors[] = $result['message'];
    }
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query - show all loans to all users
$where = "1=1";
$params = [];

if ($status_filter !== 'all') {
    if ($status_filter === 'active') {
        $where .= " AND l.status = 'active' AND l.status != 'completed'";
    } else {
        $where .= " AND l.status = ?";
        $params[] = $status_filter;
    }
}

if (!empty($search)) {
    $search_param = "%$search%";
    $search_conditions = [];
    $search_params = [];
    
    $search_conditions[] = "c.customer_name LIKE ?";
    $search_params[] = $search_param;
    
    if (is_numeric($search)) {
        $search_conditions[] = "l.loan_id = ?";
        $search_params[] = intval($search);
    }
    
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $search)) {
        $search_conditions[] = "DATE(l.application_date) = ?";
        $search_params[] = $search;
    } elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $search)) {
        $date_parts = explode('/', $search);
        $date_search = $date_parts[2] . '-' . $date_parts[0] . '-' . $date_parts[1];
        $search_conditions[] = "DATE(l.application_date) = ?";
        $search_params[] = $date_search;
    }
    
    if (!empty($search_conditions)) {
        $where .= " AND (" . implode(' OR ', $search_conditions) . ")";
        $params = array_merge($params, $search_params);
    }
}

// Get loans with payment status - handle missing loan_term_type column
try {
    $col_check = $pdo->query("SHOW COLUMNS FROM loans LIKE 'loan_term_type'")->fetch();
    
    if ($col_check) {
        $sql = "
            SELECT l.*, c.customer_name, c.phone, c.email, u.username as officer_name,
                   COALESCE(SUM(lp.payment_amount), 0) as total_paid,
                   (l.loan_amount + (l.loan_amount * l.interest_rate / 100 * CASE 
                        WHEN l.loan_term_type = 'weeks' THEN COALESCE(l.loan_term_weeks, 0)
                        ELSE COALESCE(l.loan_term_months, 0)
                    END)) as total_due,
                   CASE 
                       WHEN l.loan_term_type = 'weeks' THEN CONCAT(l.loan_term_weeks, ' weeks')
                       ELSE CONCAT(COALESCE(l.loan_term_months, 0), ' months')
                   END as term_display,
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
        ";
    } else {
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
        ";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Loans query error: " . $e->getMessage());
    $sql = "
        SELECT l.*, c.customer_name, c.phone, c.email, u.username as officer_name,
               COALESCE(SUM(lp.payment_amount), 0) as total_paid,
               (l.loan_amount + (l.loan_amount * l.interest_rate / 100 * COALESCE(l.loan_term_months, 0))) as total_due,
               CONCAT(COALESCE(l.loan_term_months, 0), ' months') as term_display
        FROM loans l
        LEFT JOIN customers c ON l.customer_id = c.customer_id
        LEFT JOIN users u ON l.officer_id = u.user_id
        LEFT JOIN loan_payments lp ON l.loan_id = lp.loan_id
        WHERE $where
        GROUP BY l.loan_id
        ORDER BY l.created_at DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$stats = getLoanStatistics();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loans Management - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
    <?php include '../includes/theme_support.php'; ?>
    <style>
        /* Small fix to prevent Bootstrap from overriding your table styles */
        .table { color: inherit; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
            /* Custom loans table header styling */
            .table thead th {
                background-color: #0a2342; /* dark blue */
                color: #fff;
                font-weight: 600;
                border-bottom: 2px solid #0a2342;
            }
    </style>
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
                    <h1><i class="fas fa-file-invoice-dollar"></i> Loans Management</h1>
                    <p>View, approve, and manage all loan applications</p>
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
            
            <div class="filter-section">
                <form method="GET" class="filter-form filter-form-inline-loans">
                    <div class="form-group">
                        <label for="search">Search</label>
                        <input type="text" name="search" id="search" class="form-control" placeholder="Customer name, Loan ID, or date" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <!-- Approved removed -->
                            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            <option value="overdue" <?php echo $status_filter === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-file-invoice-dollar"></i> Loans List</h2>
                </div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Expected</th>
                            <th>Balance</th>
                            <th>Rate</th>
                            <th>Maturity</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($loans)): ?>
                            <tr><td colspan="10" style="text-align: center; padding: 2rem;">No loans found</td></tr>
                        <?php else: ?>
                            <?php 
                            if (!isset($_SESSION['overdue_checked'])) {
                                if (function_exists('checkAndUpdateOverdueLoans')) { checkAndUpdateOverdueLoans(); }
                                if (function_exists('checkAndNotifyOverdueLoans')) { checkAndNotifyOverdueLoans(); }
                                $_SESSION['overdue_checked'] = true;
                            }
                            
                            foreach ($loans as $loan): 
                                $is_overdue = !empty($loan['next_overdue_date']) && strtotime($loan['next_overdue_date']) < strtotime(date('Y-m-d')) && ($loan['status'] !== 'completed' && $loan['status'] !== 'cleared');
                                if ($is_overdue && $loan['status'] !== 'overdue') {
                                    $update = $pdo->prepare("UPDATE loans SET status = 'overdue' WHERE loan_id = ?");
                                    $update->execute([$loan['loan_id']]);
                                    $loan['status'] = 'overdue';
                                    // Notify admin and officer who added the loan (once per session per loan)
                                    if (!isset($_SESSION['overdue_notified'])) $_SESSION['overdue_notified'] = [];
                                    if (empty($_SESSION['overdue_notified'][$loan['loan_id']])) {
                                        $admin_id = 1; // Adjust if needed
                                        $officer_id = $loan['officer_id'] ?? null;
                                        $msg = "Loan #{$loan['loan_id']} is now overdue.";
                                        if (function_exists('sendNotification')) {
                                            sendNotification($admin_id, $msg);
                                            if ($officer_id) sendNotification($officer_id, $msg);
                                        }
                                        $_SESSION['overdue_notified'][$loan['loan_id']] = true;
                                    }
                                }
                                $row_style = $is_overdue ? 'background-color: #fdeaea; color: #b00020;' : '';
                                   $row_class = $is_overdue ? 'overdue-row' : '';
                            ?>
                                <tr style="<?php echo $row_style; ?>">
                                   <tr class="<?php echo $row_class; ?>">
        <style>
                .overdue-row {
                    background-color: #fdeaea !important;
                }
        </style>
                                    <td>#<?php echo $loan['loan_id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($loan['customer_name']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($loan['phone']); ?></small>
                                    </td>
                                    <td><?php echo formatCurrency($loan['loan_amount']); ?></td>
                                    <?php $sched = getLoanNextExpectedAndRemaining($loan['loan_id']); ?>
                                    <td><?php echo formatCurrency($sched['expected_total'] ?? 0); ?></td>
                                    <td>
                                        <?php
                                        if ($loan['status'] === 'rejected') {
                                            echo formatCurrency(0);
                                        } else {
                                            $remaining = max(0, $sched['remaining_balance'] ?? 0);
                                            // Overdue logic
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
                                            echo formatCurrency($total_due);
                                            if ($overdue_interest > 0) {
                                                echo '<br><span style=\"color:#b00020;font-size:11px;\">(Overdue interest: ' . formatCurrency($overdue_interest) . ')</span>';
                                            }
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo formatInterestRate($loan['interest_rate']); ?>%</td>
                                    <td>
                                        <?php
                                        // Dynamically calculate payback_date (matches officer view logic)
                                        $base_date = !empty($loan['disbursement_date']) ? $loan['disbursement_date'] : $loan['created_at'];
                                        // Show N/A for rejected loans
                                        if ($loan['status'] === 'rejected') {
                                            echo 'N/A';
                                        } else {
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
                                            echo $payback_date ? formatDate($payback_date) : 'N/A';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $loan['status']; ?>">
                                            <?php echo ucfirst($loan['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                            <button class="btn btn-warning btn-sm manage-btn" 
                                                    data-loan-id="<?php echo $loan['loan_id']; ?>" 
                                                    data-officer="<?php echo htmlspecialchars($loan['officer_name'] ?? ''); ?>">
                                                Manage
                                            </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="manageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content text-dark">
                <div class="modal-header">
                    <h5 class="modal-title">Manage Loan Access</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="manageModalBody">
                    </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('.manage-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const loanId = btn.dataset.loanId;
                fetch('manage_access_ui.php?loan_id=' + loanId)
                    .then(res => res.text())
                    .then(html => {
                        document.getElementById('manageModalBody').innerHTML = html;
                        const modalEl = document.getElementById('manageModal');
                        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                        modal.show();
                    });
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (isCollapsed) {
                document.querySelector('.admin-container').classList.add('sidebar-collapsed');
            }
        });
    </script>
</body>
</html>