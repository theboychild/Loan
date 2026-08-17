<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireOfficer();

$user_id = $_SESSION['user_id'];

// Loan officer statistics
$total_loans = 0;
$pending_loans = 0;
$approved_loans = 0;

// Payment totals for this officer (payments received/recorded by this officer)
$total_collected = 0;
$total_principal = 0;
$total_interest = 0;
$total_payments_count = 0;

try {
    // Officer-specific loan stats
        $lstmt = $pdo->prepare("SELECT COUNT(*) as total_loans,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_loans, 
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_loans 
            FROM loans WHERE officer_id = ? OR customer_id IN (SELECT customer_id FROM customers WHERE officer_id = ?)");
        $lstmt->execute([$user_id, $user_id]);
    $lstats = $lstmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $total_loans = $lstats['total_loans'] ?? 0;
    $pending_loans = $lstats['pending_loans'] ?? 0;
    $approved_loans = $lstats['approved_loans'] ?? 0;

    // Payment aggregates (sums grouped by payments the officer recorded)
    $pstmt = $pdo->prepare("SELECT 
            COALESCE(SUM(lp.payment_amount),0) AS total_collected,
            COALESCE(SUM(lp.principal_amount),0) AS total_principal,
            COALESCE(SUM(lp.interest_amount),0) AS total_interest,
            COALESCE(COUNT(lp.payment_id),0) AS payments_count
        FROM loan_payments lp
        WHERE lp.received_by = ?");
    $pstmt->execute([$user_id]);
    $pstats = $pstmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $total_collected = $pstats['total_collected'] ?? 0;
    $total_principal = $pstats['total_principal'] ?? 0;
    $total_interest = $pstats['total_interest'] ?? 0;
    $total_payments_count = $pstats['payments_count'] ?? 0;

    // Count distinct customers for this officer (exclude rejected loans)
        $cstmt = $pdo->prepare("SELECT COUNT(DISTINCT c.customer_id) FROM customers c JOIN loans l ON c.customer_id = l.customer_id WHERE (l.officer_id = ? OR c.officer_id = ?) AND LOWER(l.status) != 'rejected'");
        $cstmt->execute([$user_id, $user_id]);
    $customers_count = $cstmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    // Tables might not exist yet on fresh installs
}

// Get recent loans (all officers can see all recent loans system-wide)
$recent_loans = [];
try {
        $stmt = $pdo->prepare("
            SELECT l.*, c.customer_name, c.phone
            FROM loans l
            JOIN customers c ON l.customer_id = c.customer_id
            WHERE l.officer_id = ? OR l.customer_id IN (SELECT customer_id FROM customers WHERE officer_id = ?)
            ORDER BY l.created_at DESC
            LIMIT 5
        ");
        $stmt->execute([$user_id, $user_id]);
    $recent_loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table doesn't exist yet
}

$user_stmt = $pdo->prepare("SELECT username, email FROM users WHERE user_id = ?");
$user_stmt->execute([$user_id]);
$user_info = $user_stmt->fetch(PDO::FETCH_ASSOC);

$notifications = getUserNotifications($user_id, 5);
$unread_count = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $unread_count = $stmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
}

// Ensure overdue logic also runs on officer side (once per session)
if (!isset($_SESSION['overdue_checked'])) {
    if (function_exists('checkAndUpdateOverdueLoans')) {
        checkAndUpdateOverdueLoans();
    }
    if (function_exists('checkAndNotifyOverdueLoans')) {
        checkAndNotifyOverdueLoans();
    }
    $_SESSION['overdue_checked'] = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Officer Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
    <?php include '../includes/theme_support.php'; ?>
</head>
<body class="theme-<?php echo $current_theme; ?>">
    <div class="officer-container admin-container">
        <?php 
        $user_type = 'officer';
        $app_name = APP_NAME;
        $app_version = APP_VERSION;
        $base_path = '../';
        $unread_count = $unread_count ?? 0;
        include '../includes/sidebar_template.php'; 
        ?>
        
        <div class="officer-main admin-main">
            <div class="page-header">
                <div>
                    <h1>Officer Dashboard</h1>
                    <p>Loan Officer Dashboard - Manage your assigned loans and customers</p>
                </div>
                <div style="display:flex; gap: var(--spacing-sm); align-items:center;">
                    <?php if ($unread_count > 0 && (!isset($_SESSION['notifications_shown']) || $_SESSION['notifications_shown'] !== true)): ?>
                        <a href="notifications.php" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 0.5rem;">
                            <i class="fas fa-bell"></i>
                            <span><?php echo $unread_count; ?> New</span>
                        </a>
                    <?php
                        // mark as shown for this session so it doesn't resurface when navigating
                        $_SESSION['notifications_shown'] = true;
                    endif; ?>
                </div>
            </div>

            <!-- Payments Summary (uses same card design as Payments page) -->
            <div class="stats-grid" style="display: flex; flex-direction: row; gap: var(--spacing-xl); margin-bottom: var(--spacing-2xl); width: 100%; flex-wrap: nowrap;">
                <div class="stat-mini-card" style="flex: 1 1 0; min-width: 0;">
                    <div class="mini-icon"><i class="fas fa-wallet"></i></div>
                    <h4>Total Collected</h4>
                    <div class="value"><?php echo formatCurrency($total_collected); ?></div>
                    <div class="muted">Sum of payments you recorded</div>
                </div>
                <div class="stat-mini-card" style="flex: 1 1 0; min-width: 0;">
                    <div class="mini-icon"><i class="fas fa-coins"></i></div>
                    <h4>Principal Collected</h4>
                    <div class="value"><?php echo formatCurrency($total_principal); ?></div>
                    <div class="muted">Portion applied to principal</div>
                </div>
                <div class="stat-mini-card" style="flex: 1 1 0; min-width: 0;">
                    <div class="mini-icon"><i class="fas fa-file-invoice-dollar"></i></div>
                    <h4>Total Loans</h4>
                    <div class="value"><?php echo number_format($total_loans); ?></div>
                    <div class="muted">Loans assigned to you</div>
                </div>
                <div class="stat-mini-card" style="flex: 1 1 0; min-width: 0;">
                    <div class="mini-icon"><i class="fas fa-users"></i></div>
                    <h4>Customers</h4>
                    <div class="value"><?php echo number_format($customers_count ?? 0); ?></div>
                    <div class="muted">Distinct customers assigned</div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Recent Loans</h2>
                </div>
                <div class="card-body">
                <?php if (empty($recent_loans)): ?>
                    <p style="text-align: center; padding: 2rem; color: #6b7280;">No loans found. Loans assigned to you will appear here once the loans table is created.</p>
                <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Loan ID</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_loans as $loan): ?>
                            <?php
                                $is_overdue = false;
                                try {
                                    $chk = $pdo->prepare("SELECT 1 FROM loan_schedule WHERE loan_id = ? AND status != 'paid' AND due_date < CURDATE() LIMIT 1");
                                    $chk->execute([$loan['loan_id']]);
                                    $is_overdue = (bool)$chk->fetchColumn();
                                } catch (PDOException $e) { }
                                if (isset($loan['status']) && strtolower($loan['status']) === 'overdue') $is_overdue = true;

                                if ($is_overdue) {
                                    $display_status = 'Overdue';
                                    $badge_class = 'status-overdue';
                                } else {
                                    $status_raw = trim(strval($loan['status'] ?? ''));
                                    if ($status_raw === '') {
                                        $display_status = 'N/A';
                                        $badge_class = 'status-default';
                                    } elseif (strtolower($status_raw) === 'completed' || strtolower($status_raw) === 'cleared') {
                                        $display_status = 'Completed';
                                        $badge_class = 'status-completed';
                                    } elseif (strtolower($status_raw) === 'rejected') {
                                        $display_status = 'Rejected';
                                        $badge_class = 'status-rejected';
                                    } elseif (strtolower($status_raw) === 'active') {
                                        $display_status = 'Active';
                                        $badge_class = 'status-active';
                                    } elseif (strtolower($status_raw) === 'approved') {
                                        $display_status = 'Approved';
                                        $badge_class = 'status-approved';
                                    } elseif (strtolower($status_raw) === 'pending') {
                                        $display_status = 'Pending';
                                        $badge_class = 'status-pending';
                                    } else {
                                        $display_status = ucfirst($status_raw);
                                        $badge_class = 'status-default';
                                    }
                                }
                            ?>
                            <tr>
                                <td>#<?php echo $loan['loan_id']; ?></td>
                                <td><?php echo htmlspecialchars($loan['customer_name']); ?></td>
                                <td><?php echo formatCurrency($loan['loan_amount'], true); ?></td>
                                <td><?php echo date('M j, Y', strtotime($loan['created_at'])); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $badge_class; ?>"><?php echo $display_status; ?></span>
                                </td>
                                <td>
                                    <a href="loans.php?view=<?php echo $loan['loan_id']; ?>" class="btn btn-sm">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Ensure toggle functions are available
        document.addEventListener('DOMContentLoaded', function() {
            // Verify sidebar toggle is available
            if (typeof toggleSidebar === 'undefined') {
                console.error('toggleSidebar function not found');
            }
            
            // Verify theme toggle is available
            if (typeof toggleTheme === 'undefined') {
                console.error('toggleTheme function not found');
            }
            
            // Force re-initialization if needed
            const container = document.querySelector('.officer-container');
            if (container) {
                const isCollapsed = localStorage.getItem('officerSidebarCollapsed') === 'true';
                if (isCollapsed) {
                    container.classList.add('sidebar-collapsed');
                }
            }
        });
    </script>
</body>
</html>

