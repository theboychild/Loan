<?php

session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdmin();

// Ensure overdue loans are updated and notifications sent once per session
if (!isset($_SESSION['overdue_checked'])) {
    if (function_exists('checkAndUpdateOverdueLoans')) {
        checkAndUpdateOverdueLoans();
    }
    if (function_exists('checkAndNotifyOverdueLoans')) {
        checkAndNotifyOverdueLoans();
    }
    $_SESSION['overdue_checked'] = true;
}

$user_id = $_SESSION['user_id'];

// Loan management statistics using functions
$stats = getLoanStatistics();
$total_loans = $stats['total_loans'];
$total_customers = 0;
try {
    $total_customers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn() ?: 0;
} catch (PDOException $e) {
    // Table doesn't exist yet
}
$total_officers = 0;
try {
    $total_officers = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'officer'")->fetchColumn() ?: 0;
} catch (PDOException $e) {
    // Table doesn't exist yet
}
$total_pending = $stats['pending_loans'];

// Get pending password reset requests
$password_reset_requests = [];
$pending_password_requests_count = 0;
try {
    $stmt = $pdo->prepare("
        SELECT prr.*, u.username, u.email, u.user_type
        FROM password_reset_requests prr
        JOIN users u ON prr.user_id = u.user_id
        WHERE prr.status = 'pending'
        ORDER BY prr.requested_at DESC
        LIMIT 5
    ");
    $stmt->execute();
    $password_reset_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $pending_password_requests_count = count($password_reset_requests);
} catch (PDOException $e) {
    // Table might not exist
}

// Get recent loans (all users can see all loans, respecting their role access)
$recent_loans = [];
try {
    $recent_loans = $pdo->query("
        SELECT l.*, c.customer_name, c.phone
        FROM loans l
        JOIN customers c ON l.customer_id = c.customer_id
        ORDER BY l.created_at DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table doesn't exist yet, will be empty array
}

// Revenue/Collection data - ensure all 7 days are represented
$collection_data = [];
$has_real_collection_data = false;
try {
    $collection_data = $pdo->query("
        SELECT DATE(payment_date) as date, SUM(CAST(payment_amount AS DECIMAL(15,2))) as daily_collection
        FROM loan_payments
        WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(payment_date)
        ORDER BY date
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Check if there's actual data
    $has_real_collection_data = !empty($collection_data) && array_sum(array_map(function($item){ return floatval($item['daily_collection'] ?? 0); }, $collection_data)) > 0;
    
    // If no data, generate last 7 days with zero values for chart display (but we won't show the chart)
    if (empty($collection_data)) {
        $collection_data = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $collection_data[] = ['date' => $date, 'daily_collection' => 0];
        }
    }
} catch (PDOException $e) {
    // Table doesn't exist yet, generate empty data for display (but we won't show the chart)
    $collection_data = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $collection_data[] = ['date' => $date, 'daily_collection' => 0];
    }
}

// Recent officer registrations
$recent_officer_applications = [];
try {
    ensureOfficerApplicationsTable();
    $stmt = $pdo->prepare("
        SELECT oa.*, u.email as user_email
        FROM officer_applications oa
        JOIN users u ON oa.user_id = u.user_id
        ORDER BY oa.created_at DESC
        LIMIT 5
    ");
    $stmt->execute();
    $recent_officer_applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recent_officer_applications = [];
}

// Get unread notifications for display
$unread_notifications = [];
$unread_count = 0;
try {
    $unread_notifications = getUserNotifications($user_id, true); // Get only unread
    $unread_count = count($unread_notifications);
} catch (PDOException $e) {
    error_log("Failed to fetch notifications: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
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
                    <h1>Admin Dashboard</h1>
                    <p>Overview of loan management system</p>
                </div>
            </div>
            
            <?php if ($unread_count > 0 && isset($_SESSION['just_logged_in']) && $_SESSION['just_logged_in'] === true): ?>
            <div id="notification-toast-container" style="position: fixed; top: 20px; right: 20px; z-index: 10000; max-width: 400px;">
                <?php foreach (array_slice($unread_notifications, 0, 5) as $notification): ?>
                <div class="notification-toast" style="background: var(--light-gray); border-left: 4px solid var(--brand-blue); padding: var(--spacing-md); margin-bottom: var(--spacing-sm); border-radius: var(--radius-md); box-shadow: var(--shadow-md); animation: slideIn 0.3s ease-out;">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div style="flex: 1;">
                            <strong style="color: var(--brand-blue); display: block; margin-bottom: var(--spacing-xs);">
                                <i class="fas fa-bell"></i> <?php echo htmlspecialchars($notification['title']); ?>
                            </strong>
                            <p style="color: var(--dark-gray); font-size: 0.9rem; margin: 0;"><?php echo htmlspecialchars($notification['message']); ?></p>
                            <small style="color: var(--medium-gray); display: block; margin-top: var(--spacing-xs);">
                                <?php echo formatDate($notification['created_at']); ?>
                            </small>
                        </div>
                        <button onclick="dismissNotification(<?php echo $notification['notification_id']; ?>, this)" style="background: none; border: none; color: var(--medium-gray); cursor: pointer; padding: 0; margin-left: var(--spacing-sm); font-size: 1.2rem;">&times;</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php
                // clear the just_logged_in flag so toasts only appear once immediately after login
                unset($_SESSION['just_logged_in']);
            endif; ?>
            
            <div class="stats-grid stats-grid-3col">
                <div class="stat-card">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <h3>Total Loans</h3>
                    <div class="value"><?php echo number_format($total_loans); ?></div>
                    <div class="change">Active loans in system</div>
                </div>
            
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <h3>Total Customers</h3>
                    <div class="value"><?php echo number_format($total_customers); ?></div>
                    <div class="change">Registered customers</div>
                </div>
            
                <div class="stat-card">
                    <i class="fas fa-user-tie"></i>
                    <h3>Loan Officers</h3>
                    <div class="value"><?php echo number_format($total_officers); ?></div>
                        <div class="change">Active officers</div>
                </div>
            
                
            </div>
            
            <?php if ($has_real_collection_data): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-chart-bar"></i> Collections (Last 7 Days)</h2>
                </div>
                <div class="card-body">
                    <div class="chart-wrapper">
                        <canvas id="collectionChart"></canvas>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($pending_password_requests_count > 0): ?>
            <div class="card" style="border-left: 4px solid var(--warning-yellow);">
                <div class="card-header">
                    <h2 class="card-title">
                        <i class="fas fa-key"></i> Password Reset Requests 
                        <span class="badge status-pending" style="margin-left: var(--spacing-sm);"><?php echo $pending_password_requests_count; ?> Pending</span>
                    </h2>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Officer</th>
                                    <th>Email</th>
                                    <th>Requested</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($password_reset_requests as $request): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($request['username']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($request['email']); ?></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($request['requested_at'])); ?></td>
                                        <td>
                                            <a href="officer_account.php?id=<?php echo $request['user_id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (count($password_reset_requests) >= 5): ?>
                        <div style="text-align: center; margin-top: var(--spacing-md);">
                            <a href="officers.php" class="btn btn-outline">View All Officers</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($recent_officer_applications)): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-user-tie"></i> Latest Officer Registrations</h2>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone(s)</th>
                                    <th>National ID</th>
                                    <th>Submitted</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_officer_applications as $application): ?>
                                    <?php
                                        $extraPhones = [];
                                        if (!empty($application['phone_numbers'])) {
                                            $decoded = json_decode($application['phone_numbers'], true);
                                            if (is_array($decoded) && !empty($decoded)) {
                                                $extraPhones = array_map('htmlspecialchars', $decoded);
                                            }
                                        }
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($application['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($application['user_email']); ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($application['primary_phone']); ?>
                                            <?php if (!empty($extraPhones)): ?>
                                                <br><small>Extra: <?php echo implode(', ', $extraPhones); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($application['national_id']); ?></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($application['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-list"></i> Recent Loans</h2>
                </div>
                <div class="card-body">
                <?php if (empty($recent_loans)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No loans found. Loans will appear here once the loans table is created.</p>
                    </div>
                <?php else: ?>
                <div class="table-responsive">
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
                                // Determine overdue by checking loan_schedule for past-due unpaid installments
                                $is_overdue = false;
                                try {
                                    $chk = $pdo->prepare("SELECT 1 FROM loan_schedule WHERE loan_id = ? AND status != 'paid' AND due_date < CURDATE() LIMIT 1");
                                    $chk->execute([$loan['loan_id']]);
                                    $is_overdue = (bool)$chk->fetchColumn();
                                } catch (PDOException $e) { }

                                // If loan status explicitly set to overdue, respect it
                                if (isset($loan['status']) && strtolower($loan['status']) === 'overdue') $is_overdue = true;

                                // Build display status and badge class
                                if ($is_overdue) {
                                    $display_status = 'Overdue';
                                    $badge_class = 'status-overdue';
                                } else {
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
                                    } elseif (strtolower($status_raw) === 'overdue') {
                                        $display_status = 'Overdue';
                                        $badge_class = 'status-overdue';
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
                                    <a href="loans.php?view=<?php echo $loan['loan_id']; ?>" class="btn btn-sm btn-primary">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>
    <script>
    // Collection graph with dynamic scaling based on data
    (function(){
        const collectionCtx = document.getElementById('collectionChart');
        if (!collectionCtx) return;

        const rawData = <?php echo json_encode(array_map(function($item){ return (float)($item['daily_collection'] ?? 0); }, $collection_data)); ?>;
        const labels  = <?php echo json_encode(array_map(function($item){ return date('M d', strtotime($item['date'])); }, $collection_data)); ?>;
        const maxValue = rawData.length ? Math.max.apply(null, rawData.concat([1])) : 1;

        new Chart(collectionCtx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Daily Collections (UGX)',
                    data: rawData,
                    backgroundColor: 'rgba(30, 58, 138, 0.8)',
                    borderColor: 'rgba(30, 58, 138, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 2.5,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                if (maxValue >= 1000000) return 'UGX ' + (value / 1000000).toFixed(1) + 'M';
                                if (maxValue >= 1000) return 'UGX ' + (value / 1000).toFixed(1) + 'K';
                                return 'UGX ' + parseInt(value).toLocaleString();
                            }
                        }
                    }
                },
                plugins: {
                    legend: { display: true }
                }
            }
        });
    })();
    </script>
        
        <script>
        // Notification dismissal
        function dismissNotification(notificationId, button) {
            fetch('../api/dismiss_notification.php?id=' + notificationId, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    button.closest('.notification-toast').style.animation = 'slideOut 0.3s ease-out';
                    setTimeout(() => {
                        button.closest('.notification-toast').remove();
                    }, 300);
                }
            })
            .catch(error => {
                console.error('Error dismissing notification:', error);
                button.closest('.notification-toast').remove();
            });
        }
        
        // Auto-dismiss notifications after 10 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const toasts = document.querySelectorAll('.notification-toast');
            toasts.forEach(toast => {
                setTimeout(() => {
                    toast.style.animation = 'slideOut 0.3s ease-out';
                    setTimeout(() => toast.remove(), 300);
                }, 10000);
            });
        });
        </script>
        
        <style>
        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(400px);
                opacity: 0;
            }
        }
        </style>

        <!-- Modal for Status Filter Export -->
        <div id="statusFilterModal" class="modal" style="display: none;">
            <div class="modal-content" style="max-width: 500px;">
                <div class="modal-header">
                    <h2>Export Loans by Status</h2>
                    <button type="button" class="modal-close" onclick="closeStatusFilterModal()">&times;</button>
                </div>
                <div class="modal-body">
                    <p style="margin-bottom: var(--spacing-md);">Select one or more loan statuses to include in the PDF report:</p>
                    <form id="statusFilterForm" method="POST" action="export_loans_by_status_pdf.php">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--spacing-md); margin-bottom: var(--spacing-lg);">
                            <label class="checkbox-label">
                                <input type="checkbox" name="statuses[]" value="pending"> 
                                <span>Pending</span>
                            </label>
                            <label class="checkbox-label">
                                <input type="checkbox" name="statuses[]" value="pending"> 
                                <span>Pending</span>
                            </label>
                            <label class="checkbox-label">
                                <input type="checkbox" name="statuses[]" value="rejected"> 
                                <span>Rejected</span>
                            </label>
                            <label class="checkbox-label">
                                <input type="checkbox" name="statuses[]" value="active"> 
                                <span>Active</span>
                            </label>
                            <label class="checkbox-label">
                                <input type="checkbox" name="statuses[]" value="completed"> 
                                <span>Completed</span>
                            </label>
                            <label class="checkbox-label">
                                <input type="checkbox" name="statuses[]" value="overdue"> 
                                <span>Overdue</span>
                            </label>
                        </div>

                        <div style="margin-bottom: var(--spacing-md);">
                            <button type="button" onclick="selectAllStatuses()" class="btn btn-outline" style="width: 100%; margin-bottom: var(--spacing-sm);">
                                <i class="fas fa-check-square"></i> Select All
                            </button>
                            <button type="button" onclick="clearAllStatuses()" class="btn btn-outline" style="width: 100%;">
                                <i class="fas fa-square"></i> Clear All
                            </button>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeStatusFilterModal()">Cancel</button>
                    <button type="button" class="btn btn-danger" onclick="submitStatusFilter()">
                        <i class="fas fa-download"></i> Download PDF
                    </button>
                </div>
            </div>
        </div>

        <script>
        function openStatusFilterModal() {
            document.getElementById('statusFilterModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeStatusFilterModal() {
            document.getElementById('statusFilterModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        function selectAllStatuses() {
            document.querySelectorAll('#statusFilterForm input[type="checkbox"]').forEach(cb => {
                cb.checked = true;
            });
        }

        function clearAllStatuses() {
            document.querySelectorAll('#statusFilterForm input[type="checkbox"]').forEach(cb => {
                cb.checked = false;
            });
        }

        function submitStatusFilter() {
            const checkboxes = document.querySelectorAll('#statusFilterForm input[type="checkbox"]:checked');
            if (checkboxes.length === 0) {
                alert('Please select at least one status');
                return;
            }
            document.getElementById('statusFilterForm').submit();
            closeStatusFilterModal();
        }

        // Close modal when clicking outside of it
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('statusFilterModal');
            if (event.target === modal) {
                closeStatusFilterModal();
            }
        });
        </script>

        <style>
        .modal {
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: var(--light-bg, #ffffff);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--spacing-lg);
            border-bottom: 1px solid var(--border-color, #e0e0e0);
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--medium-gray, #666);
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close:hover {
            color: var(--dark-text, #000);
        }

        .modal-body {
            padding: var(--spacing-lg);
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: var(--spacing-sm);
            padding: var(--spacing-lg);
            border-top: 1px solid var(--border-color, #e0e0e0);
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            cursor: pointer;
            user-select: none;
        }

        .checkbox-label input[type="checkbox"] {
            margin-right: var(--spacing-sm);
            cursor: pointer;
            width: 18px;
            height: 18px;
        }

        .checkbox-label span {
            font-size: 0.95rem;
        }
        </style>
</body>
</html>