<?php
// DEBUG: Show all errors for troubleshooting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once '../config.php';
require_once '../functions.php';
requireOfficer();

$is_admin = false;
$user_id = $_SESSION['user_id'];
$errors = [];
$success = false;
$success_message = '';

// Officers cannot approve/reject/disburse loans - only admins can
// Removed loan action handlers for officers

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query: default show ALL loans. Status filter is applied only when selected.

// Officer can see their own loans and those granted by admin

$where = "(l.officer_id = ? OR l.customer_id IN (SELECT customer_id FROM customers WHERE officer_id = ?)) OR l.loan_id IN (SELECT loan_id FROM officer_loan_access WHERE officer_id = ?)";
$params = [$user_id, $user_id, $user_id];


// If a status filter is explicitly set, apply it case-insensitively
if ($status_filter !== 'all') {
    $where .= " AND LOWER(l.status) = ?";
    $params[] = strtolower($status_filter);
}


// Search by customer name or loan id
if (!empty($search)) {
    $search_param = "%$search%";
    $where .= " AND (c.customer_name LIKE ?";
    $params[] = $search_param;
    if (is_numeric($search)) {
        $where .= " OR l.loan_id = ?";
        $params[] = intval($search);
    }
    $where .= ")";
}

// Build admin-like aggregate query (resilient to missing columns)
try {
    $col_check = $pdo->query("SHOW COLUMNS FROM loans LIKE 'loan_term_type'")->fetch();
} catch (PDOException $e) {
    $col_check = false;
    echo '<div style="color:red;font-weight:bold;">PDO Error (col_check): ' . htmlspecialchars($e->getMessage()) . '</div>';
}

if ($col_check) {
    $sql = "
        SELECT l.*, c.customer_name, c.phone, c.email, u.username as officer_name,
               COALESCE(SUM(lp.payment_amount), 0) as total_paid,
               (l.loan_amount + (l.loan_amount * l.interest_rate / 100 * 
                CASE 
                    WHEN l.loan_term_type = 'weeks' THEN COALESCE(l.loan_term_weeks, 0)
                    ELSE COALESCE(l.loan_term_months, 0)
                END)) as total_due,
               CASE 
                   WHEN l.loan_term_type = 'weeks' THEN CONCAT(l.loan_term_weeks, ' weeks')
                   ELSE CONCAT(COALESCE(l.loan_term_months, 0), ' months')
               END as term_display,
               l.created_at, l.loan_term_type, l.loan_term_weeks, l.loan_term_months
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
               (l.loan_amount + (l.loan_amount * l.interest_rate / 100 * COALESCE(l.loan_term_months, 0))) as total_due,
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


try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo '<div style="color:red;font-weight:bold;">PDO Error (main query): ' . htmlspecialchars($e->getMessage()) . '</div>';
    $loans = [];
}

// Optional debug panel: visit ?debug=1 to see SQL, params and returned count
$show_debug = isset($_GET['debug']) && $_GET['debug'] == 1;
if ($show_debug) {
    echo "<div style=\"padding:12px;background:#0b1220;color:#dff6ff;margin:12px;border-radius:6px;font-family:monospace;\">";
    echo "<strong>DEBUG - officer/loans.php</strong><br>SQL:<pre style=\"white-space:pre-wrap;color:#bfefff;\">" . htmlspecialchars($sql) . "</pre>";
    echo "Params:<pre style=\"white-space:pre-wrap;color:#bfefff;\">" . htmlspecialchars(json_encode($params)) . "</pre>";
    echo "Returned: " . count($loans) . " loans";
    echo "</div>";
}

// Get loan statistics (system-wide for all officers to see)
$stats = getLoanStatistics();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Loans - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" onerror="this.onerror=null;this.href='../assets/css/fontawesome-all.min.css';">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
    <?php include '../includes/theme_support.php'; ?>
</head>
<body class="theme-<?php echo $current_theme; ?>">
    <div class="officer-container">
        <?php 
        $user_type = 'officer';
        $app_name = APP_NAME;
        $app_version = APP_VERSION;
        $base_path = '../';
        $unread_count = $unread_count ?? 0;
        include '../includes/sidebar_template.php'; 
        ?>
        
        <div class="officer-main">
            <div class="page-header">
                <div>
                        <h1><i class="fas fa-file-invoice-dollar"></i> Loans</h1>
                            <p>View and manage all loans</p>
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
                        <input type="text" name="search" id="search" class="form-control" placeholder="Customer name or Loan ID" value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            <option value="defaulted" <?php echo $status_filter === 'defaulted' ? 'selected' : ''; ?>>Defaulted</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary" style="white-space:nowrap;">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <a href="loans.php" class="btn btn-outline" style="white-space:nowrap;">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </form>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-file-invoice-dollar"></i> My Loans</h2>
                </div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Balance</th>
                            <th>Rate</th>
                            <th>Term</th>
                            <th>Maturity</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- DEBUG INFO -->
                        <tr style="background: #f0f0f0; display: none;">
                            <td colspan="8" style="padding: 10px; font-size: 11px; color: #666;">
                                DEBUG: Total loans = <?php echo count($loans); ?> | User ID = <?php echo $user_id; ?>
                            </td>
                        </tr>
                        
                        <?php if (empty($loans)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: var(--spacing-2xl); color: var(--medium-gray);">
                                    <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: var(--spacing-md); opacity: 0.3;"></i>
                                    <p>No loans found</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            // Check for overdue loans and send notifications (only once per page load)
                            if (!isset($_SESSION['overdue_checked'])) {
                                if (function_exists('checkAndUpdateOverdueLoans')) {
                                    checkAndUpdateOverdueLoans();
                                }
                                if (function_exists('checkAndNotifyOverdueLoans')) {
                                    checkAndNotifyOverdueLoans();
                                }
                                $_SESSION['overdue_checked'] = true;
                            }
                            
                            foreach ($loans as $loan): 
                                // Build display status and badge class (match admin)
                                $status_raw = trim(strval($loan['status'] ?? ''));
                                if ($status_raw === '') {
                                    $display_status = 'N/A';
                                    $badge_class = 'status-default';
                                } elseif (in_array(strtolower($status_raw), ['completed','cleared'])) {
                                    $display_status = 'Completed';
                                    $badge_class = 'status-completed';
                                } elseif (strtolower($status_raw) === 'active') {
                                    $display_status = 'Active';
                                    $badge_class = 'status-active';
                                } elseif (strtolower($status_raw) === 'rejected') {
                                    $display_status = 'Rejected';
                                    $badge_class = 'status-rejected';
                                } elseif (strtolower($status_raw) === 'approved') {
                                    $display_status = 'Approved';
                                    $badge_class = 'status-approved';
                                } elseif (strtolower($status_raw) === 'pending') {
                                    $display_status = 'Pending';
                                    $badge_class = 'status-pending';
                                } elseif (strtolower($status_raw) === 'overdue') {
                                    $display_status = 'Overdue';
                                    $badge_class = 'status-overdue';
                                } else {
                                    $display_status = ucfirst($status_raw);
                                    $badge_class = 'status-default';
                                }
                                // Build display status and badge class (match admin)
                                $status_raw = trim(strval($loan['status'] ?? ''));
                                if ($status_raw === '') {
                                    $display_status = 'N/A';
                                    $badge_class = 'status-default';
                                } elseif (in_array(strtolower($status_raw), ['completed','cleared'])) {
                                    $display_status = 'Completed';
                                    $badge_class = 'status-completed';
                                } elseif (strtolower($status_raw) === 'active') {
                                    $display_status = 'Active';
                                    $badge_class = 'status-active';
                                } elseif (strtolower($status_raw) === 'rejected') {
                                    $display_status = 'Rejected';
                                    $badge_class = 'status-rejected';
                                } elseif (strtolower($status_raw) === 'approved') {
                                    $display_status = 'Approved';
                                    $badge_class = 'status-approved';
                                } elseif (strtolower($status_raw) === 'pending') {
                                    $display_status = 'Pending';
                                    $badge_class = 'status-pending';
                                } elseif (strtolower($status_raw) === 'overdue') {
                                    $display_status = 'Overdue';
                                    $badge_class = 'status-overdue';
                                } else {
                                    $display_status = ucfirst($status_raw);
                                    $badge_class = 'status-default';
                                }
                            ?>
                                <tr>
                                    <tr<?php echo ($display_status === 'Overdue') ? ' style="background-color: #ffebee;"' : ''; ?>>
                                        <td>#<?php echo $loan['loan_id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($loan['customer_name']); ?></strong><br>
                                            <small style="color: var(--medium-gray);"><?php echo htmlspecialchars($loan['phone']); ?></small>
                                        </td>
                                        <td><?php echo formatCurrency($loan['loan_amount']); ?></td>
                                        <?php
                                        // Officer side: show balance as 0 for rejected loans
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
                                        if ($payback_date && strtolower($status_raw) === 'overdue' && $today > new DateTime($payback_date)) {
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
                                        ?>
                                        <td>
                                            <?php
                                            if (strtolower($status_raw) === 'rejected') {
                                                echo formatCurrency(0);
                                            } else {
                                                echo formatCurrency($total_due);
                                                if ($overdue_interest > 0) {
                                                    echo '<br><span style="color:#b00020;font-size:11px;">(Overdue interest: ' . formatCurrency($overdue_interest) . ')</span>';
                                                }
                                            }
                                            ?>
                                        </td>
                                        <td><?php echo number_format($loan['interest_rate'], 2); ?>%</td>
                                        <td><?php echo $loan['term_display'] ?? (($loan['loan_term_months'] ?? 0) . ' months'); ?></td>
                                        <td>
                                            <?php
                                            // Calculate payback date: created_at + term
                                            $payback_date = null;
                                            if (!empty($loan['created_at'])) {
                                                $base = new DateTime($loan['created_at']);
                                                if ($loan['loan_term_type'] === 'weeks' && !empty($loan['loan_term_weeks'])) {
                                                    $base->modify('+' . intval($loan['loan_term_weeks']) . ' weeks');
                                                } elseif (!empty($loan['loan_term_months'])) {
                                                    $base->modify('+' . intval($loan['loan_term_months']) . ' months');
                                                }
                                                $payback_date = $base->format('Y-m-d');
                                            }
                                            echo $payback_date ? formatDate($payback_date) : 'N/A';
                                            ?>
                                        </td>
                                        <td>
                                            <span class="status-badge <?php echo $badge_class; ?>"><?php echo $display_status; ?></span>
                                        </td>
                                        <td>
                                            <div style="display: flex; gap: var(--spacing-xs);">
                                                <a href="customer_account.php?id=<?php echo $loan['customer_id']; ?>" class="btn btn-outline btn-sm">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                            </div>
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
    
    <script>
    // Ensure toggle functions are available
    document.addEventListener('DOMContentLoaded', function() {
        // Sidebar toggle check
        if (typeof toggleSidebar === 'undefined') {
            console.error('toggleSidebar function not found');
        }
        // Theme toggle check
        if (typeof toggleTheme === 'undefined') {
            console.error('toggleTheme function not found');
        }
        // Sidebar state
        const container = document.querySelector('.officer-container');
        if (container) {
            const isCollapsed = localStorage.getItem('officerSidebarCollapsed') === 'true';
            if (isCollapsed) {
                container.classList.add('sidebar-collapsed');
            }
        }

        // Make all modals (including manage) appear instantly
        document.querySelectorAll('.modal').forEach(function(modal) {
            modal.style.transition = 'none';
        });
        // If you use jQuery for modals, override fadeIn/fadeOut for .modal
        if (window.jQuery) {
            (function($){
                var _fadeIn = $.fn.fadeIn;
                var _fadeOut = $.fn.fadeOut;
                $.fn.fadeIn = function(speed, callback) {
                    if (this.hasClass('modal')) return this.show(0, callback);
                    return _fadeIn.apply(this, arguments);
                };
                $.fn.fadeOut = function(speed, callback) {
                    if (this.hasClass('modal')) return this.hide(0, callback);
                    return _fadeOut.apply(this, arguments);
                };
            })(window.jQuery);
        }
    });
    </script>
</body>
</html>

