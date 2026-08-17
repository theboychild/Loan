<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdmin();

$user_id = $_SESSION['user_id'];
$officer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$officer_id) {
    header("Location: officers.php");
    exit();
}

$errors = [];
$success = false;

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_officer'])) {
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone']);
    
    // Validation
    if (empty($username)) {
        $errors[] = "Username is required";
    }
    
    if (empty($phone)) {
        $errors[] = "Phone number is required";
    } elseif (!validatePhone($phone)) {
        $errors[] = "Invalid phone number format";
    }
    
    if (!empty($email) && !validateEmail($email)) {
        $errors[] = "Invalid email format";
    }
    
    // Check if email already exists (excluding current officer)
    if (empty($errors) && !empty($email)) {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $stmt->execute([$email, $officer_id]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "An officer with this email already exists";
        }
    }
    
    // Check if phone already exists (excluding current officer)
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE phone = ? AND user_id != ?");
        $stmt->execute([$phone, $officer_id]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "An officer with this phone number already exists";
        }
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE users 
                SET username = ?, email = ?, phone = ?
                WHERE user_id = ? AND user_type = 'officer'
            ");
            $stmt->execute([$username, $email, $phone, $officer_id]);
            
            logAudit($user_id, 'Update Officer', 'users', $officer_id, null, ['username' => $username]);
            $success = true;
            // Refresh officer data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? AND user_type = 'officer'");
            $stmt->execute([$officer_id]);
            $officer = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $errors[] = "Error updating officer: " . $e->getMessage();
        }
    }
}

// Get officer details
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? AND user_type = 'officer'");
    $stmt->execute([$officer_id]);
    $officer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$officer) {
        header("Location: officers.php");
        exit();
    }
    
    // Fetch languages from officer_applications
    try {
        $stmt_lang = $pdo->prepare("SELECT languages FROM officer_applications WHERE user_id = ? LIMIT 1");
        $stmt_lang->execute([$officer_id]);
        $lang_row = $stmt_lang->fetch(PDO::FETCH_ASSOC);
        $officer['languages'] = $lang_row ? $lang_row['languages'] : '';
    } catch (Exception $e) {
        $officer['languages'] = '';
    }
} catch (PDOException $e) {
    header("Location: officers.php");
    exit();
}


// Get all loans added by officer or granted to officer (use officer_id, not session user_id)
if (function_exists('tableExists') && tableExists('loans')) {
    try {
        $check_column = $pdo->query("SHOW COLUMNS FROM loans LIKE 'loan_term_type'")->fetch();
        $where = "(l.officer_id = :oid OR l.loan_id IN (SELECT loan_id FROM officer_loan_access WHERE officer_id = :oid2))";
        if ($check_column) {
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
                LIMIT 200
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
                LIMIT 200
            ";
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['oid' => $officer_id, 'oid2' => $officer_id]);
        $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $loans = [];
    }
} else {
    $loans = [];
}


// Get all payments received by officer (for any loan they have access to)
if (function_exists('tableExists') && tableExists('loan_payments') && tableExists('loans')) {
    try {
        $stmt = $pdo->prepare("
            SELECT lp.*, l.loan_id, c.customer_name
            FROM loan_payments lp
            LEFT JOIN loans l ON lp.loan_id = l.loan_id
            LEFT JOIN customers c ON l.customer_id = c.customer_id
            WHERE lp.received_by = :oid
            ORDER BY lp.payment_date DESC
            LIMIT 50
        ");
        $stmt->execute(['oid' => $officer_id]);
        $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $payments = [];
    }
} else {
    $payments = [];
}

// Calculate performance metrics
$total_loans = count($loans);
$active_loans = 0;
$pending_loans = 0;
$approved_loans = 0;
$completed_loans = 0;

$total_loan_amount = 0;
$total_collected = 0;
$total_customers = 0;
$total_due = 0;

$customer_ids = [];
foreach ($loans as $loan) {
    if (!in_array($loan['customer_id'], $customer_ids)) {
        $customer_ids[] = $loan['customer_id'];
        $total_customers++;
    }
    
    if ($loan['status'] === 'active' || $loan['status'] === 'approved') {
        $active_loans++;
    }
    if ($loan['status'] === 'pending') {
        $pending_loans++;
    }
    if ($loan['status'] === 'approved') {
        $approved_loans++;
    }
    if ($loan['status'] === 'completed') {
        $completed_loans++;
    }
    

    // Only count non-rejected loans for sent out and due
    if (strtolower($loan['status']) !== 'rejected') {
        $total_loan_amount += $loan['loan_amount'];
        // Calculate total due (principal + interest for the full term)
        if (isset($loan['loan_term_type']) && $loan['loan_term_type'] === 'weeks') {
            $term = $loan['loan_term_weeks'] ?? 0;
        } else {
            $term = $loan['loan_term_months'] ?? 0;
        }
        $interest = $loan['loan_amount'] * $loan['interest_rate'] / 100 * $term;
        $total_due += $loan['loan_amount'] + $interest;
    }
}

foreach ($payments as $payment) {
    $total_collected += $payment['payment_amount'];
}

// Get recent activity
$recent_activity = [];
try {
    $stmt = $pdo->prepare("
        SELECT action, table_name, created_at
        FROM audit_log
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$officer_id]);
    $recent_activity = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table might not exist
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Officer Account - <?php echo htmlspecialchars($officer['username']); ?> - <?php echo APP_NAME; ?></title>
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
                <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                    <div style="display: flex; gap: var(--spacing-md); align-items: center;">
                        <div>
                            <h1><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($officer['username']); ?></h1>
                            <p>Officer Account</p>
                        </div>
                    </div>
                    <div>
                        <a href="officers.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> Back to Officers
                        </a>
                    </div>
                </div>
            </div>
            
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
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <p><strong>Officer information updated successfully!</strong></p>
                </div>
            <?php endif; ?>
            
            <!-- Officer Stats Row -->
            <div style="display: flex; gap: 24px; margin-bottom: 32px; flex-wrap: wrap;">
                <div class="stat-card" style="flex:1; min-width:200px; background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); padding: 24px 20px; display: flex; flex-direction: column; align-items: flex-start;">
                    <div style="font-size: 1.2rem; color: #888; margin-bottom: 8px;"><i class="fas fa-clipboard-list"></i> Loans Assigned</div>
                    <div style="font-size: 2.1rem; font-weight: 700; color: var(--primary-color);"> <?php echo $total_loans; ?> </div>
                </div>
                <div class="stat-card" style="flex:1; min-width:200px; background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); padding: 24px 20px; display: flex; flex-direction: column; align-items: flex-start;">
                    <div style="font-size: 1.2rem; color: #888; margin-bottom: 8px;"><i class="fas fa-arrow-up"></i> Total Sent Out</div>
                    <div style="font-size: 2.1rem; font-weight: 700; color: var(--primary-color);"> <?php echo formatCurrency($total_loan_amount); ?> </div>
                </div>
                <div class="stat-card" style="flex:1; min-width:200px; background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); padding: 24px 20px; display: flex; flex-direction: column; align-items: flex-start;">
                    <div style="font-size: 1.2rem; color: #888; margin-bottom: 8px;"><i class="fas fa-arrow-down"></i> Total Collected</div>
                    <div style="font-size: 2.1rem; font-weight: 700; color: var(--primary-color);"> <?php echo formatCurrency($total_collected); ?> </div>
                </div>
                <div class="stat-card" style="flex:1; min-width:200px; background: #fff; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.04); padding: 24px 20px; display: flex; flex-direction: column; align-items: flex-start;">
                    <div style="font-size: 1.2rem; color: #888; margin-bottom: 8px;"><i class="fas fa-percentage"></i> Collection Rate</div>
                    <div style="font-size: 2.1rem; font-weight: 700; color: var(--primary-color);">
                        <?php
                        $collection_rate = ($total_due > 0) ? ($total_collected / $total_due * 100) : 0;
                        echo number_format($collection_rate, 1) . '%';
                        ?>
                    </div>
                </div>
            </div>
            <!-- End Officer Stats Row -->
            <div class="card">
                <div class="card-header">
                    <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                        <h2 class="card-title"><i class="fas fa-user"></i> Officer Information</h2>
                        <button onclick="toggleEdit()" class="btn btn-primary" id="editToggleBtn">
                            <i class="fas fa-edit"></i> Edit Information
                        </button>
                    </div>
                </div>
                <div class="card-body">
                
                <form method="POST" id="editForm" style="display: none;">
                    <input type="hidden" name="update_officer" value="1">
                    
                    <div class="form-row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--spacing-lg); margin-bottom: var(--spacing-lg);">
                        <div class="form-group">
                            <label for="username">Username <span class="required-indicator">*</span></label>
                            <input type="text" name="username" id="username" class="form-control" value="<?php echo htmlspecialchars($officer['username']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($officer['email']); ?>">
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone <span class="required-indicator">*</span></label>
                            <input type="text" name="phone" id="phone" class="form-control" value="<?php echo htmlspecialchars($officer['phone']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="languages">Languages</label>
                            <input type="text" name="languages" id="languages" class="form-control" value="<?php echo htmlspecialchars($officer['languages'] ?? ''); ?>" placeholder="e.g., English, Luganda, Swahili">
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: var(--spacing-md); justify-content: flex-end;">
                        <button type="button" onclick="toggleEdit()" class="btn btn-outline">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
                
                <div id="infoDisplay" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--spacing-lg);">
                    <div class="info-item">
                        <label>Username</label>
                        <div class="info-value"><?php echo htmlspecialchars($officer['username']); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Email</label>
                        <div class="info-value"><?php echo htmlspecialchars($officer['email']); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Phone</label>
                        <div class="info-value"><?php echo htmlspecialchars($officer['phone']); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Languages</label>
                        <div class="info-value"><?php echo htmlspecialchars($officer['languages'] ?? ''); ?></div>
                    </div>
                    <div class="info-item">
                        <label>Status</label>
                        <div class="info-value">
                            <span class="status-badge <?php echo ($officer['is_active'] ?? 1) == 1 ? 'status-active' : 'status-inactive'; ?>">
                                <?php echo ($officer['is_active'] ?? 1) == 1 ? 'Active' : 'Inactive'; ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <label>Member Since</label>
                        <div class="info-value"><?php echo date('M j, Y', strtotime($officer['created_at'])); ?></div>
                    </div>
                </div>
                <!-- Officer Loans Table -->
                </div>
            </div>
                          <div class="card" style="margin-top: var(--spacing-xl);">
                    <div style="padding: 16px 24px 0 24px; font-weight: 500; color: var(--primary-color);">
                        Total Loans: <?php echo $total_loans; ?>
                    </div>
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-file-invoice-dollar"></i> My Loans</h2>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Loan ID</th>
                                        <th>Customer</th>
                                        <th>Amount</th>
                                        <th>Balance</th>
                                        <th>Interest Rate</th>
                                        <th>Term</th>
                                        <th>Application Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- DEBUG INFO -->
                                    <tr style="background: #f0f0f0; display: none;">
                                        <td colspan="8" style="padding: 10px; font-size: 11px; color: #666;">
                                            DEBUG: Total loans = <?php echo count($loans); ?> | User ID = <?php echo $officer_id; ?>
                                        </td>
                                    </tr>
                                    <?php if (empty($loans)): ?>
                                        <tr>
                                            <td colspan="9" style="text-align: center; padding: var(--spacing-2xl); color: var(--medium-gray);">
                                                <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: var(--spacing-md); opacity: 0.3;"></i>
                                                <p>No loans found</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php 
                                        foreach ($loans as $loan): 
                                            // Determine overdue by checking loan_schedule for past-due unpaid installments
                                            $is_overdue = false;
                                            try {
                                                $chk = $pdo->prepare("SELECT 1 FROM loan_schedule WHERE loan_id = ? AND status != 'paid' AND due_date < CURDATE() LIMIT 1");
                                                $chk->execute([$loan['loan_id']]);
                                                $is_overdue = (bool)$chk->fetchColumn();
                                            } catch (PDOException $e) { }

                                            // If loan status explicitly set to overdue, respect it
                                            $status_raw = trim(strval($loan['status'] ?? ''));
                                            if (isset($loan['status']) && strtolower($loan['status']) === 'overdue') $is_overdue = true;

                                            // Build display status and badge class (match admin)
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
                                            $sched = function_exists('getLoanNextExpectedAndRemaining') ? getLoanNextExpectedAndRemaining($loan['loan_id']) : ['remaining_balance' => 0];
                                        ?>
                                            <tr<?php echo ($display_status === 'Overdue') ? ' style="background-color: #ffebee;"' : ''; ?>>
                                                <td>#<?php echo $loan['loan_id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($loan['customer_name']); ?></strong><br>
                                                    <small style="color: var(--medium-gray);"><?php echo htmlspecialchars($loan['phone']); ?></small>
                                                </td>
                                                <td><?php echo formatCurrency($loan['loan_amount']); ?></td>
                                                <td>
                                                    <?php
                                                    if (strtolower($status_raw) === 'rejected') {
                                                        echo formatCurrency(0);
                                                    } else {
                                                        echo formatCurrency(max(0, $sched['remaining_balance'] ?? 0));
                                                    }
                                                    ?>
                                                </td>
                                                <td><?php echo number_format($loan['interest_rate'], 2); ?>%</td>
                                                <td><?php echo $loan['term_display'] ?? (($loan['loan_term_months'] ?? 0) . ' months'); ?></td>
                                                <td><?php echo formatDate($loan['application_date']); ?></td>
                                                <td>
                                                    <span class="status-badge <?php echo $badge_class; ?>"><?php echo $display_status; ?></span>
                                                </td>
                                                <td>
                                                    <div style="display: flex; gap: var(--spacing-xs);">
                                                        <a href="../officer/customer_account.php?id=<?php echo $loan['customer_id']; ?>" class="btn btn-outline btn-sm">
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
  
            <!-- Loan History section removed -->
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-money-bill-wave"></i> Recent Payments Received</h2>
                </div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Payment ID</th>
                                    <th>Loan ID</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Date</th>
                                    <th>Method</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($payments)): ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: var(--spacing-2xl); color: var(--medium-gray);">
                                            <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: var(--spacing-md); opacity: 0.3;"></i>
                                            <p>No payments found</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($payments as $payment): ?>
                                        <tr>
                                            <td>#<?php echo $payment['payment_id']; ?></td>
                                            <td>#<?php echo $payment['loan_id']; ?></td>
                                            <td><?php echo htmlspecialchars($payment['customer_name']); ?></td>
                                            <td><?php echo formatCurrency($payment['payment_amount']); ?></td>
                                            <td><?php echo date('M j, Y', strtotime($payment['payment_date'])); ?></td>
                                            <td><?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <?php
            // Get officer application details
            $application = null;
            try {
                if (function_exists('ensureOfficerApplicationsTable')) {
                    ensureOfficerApplicationsTable();
                }
                $stmt = $pdo->prepare("SELECT * FROM officer_applications WHERE user_id = ?");
                $stmt->execute([$officer_id]);
                $application = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                // Table might not exist or other DB error
            }
            
            // Get officer documents
            $officer_documents = getOfficerDocuments($officer_id);
            
            // Get officer education
            $officer_education = getOfficerEducation($officer_id);
            ?>
            
            <?php if ($application): ?>
            <div class="card" style="margin-top: var(--spacing-xl);">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-file-alt"></i> Application Details</h2>
                </div>
                <div class="card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--spacing-md);">
                        <div><strong>Date of Birth:</strong> <?php echo date('M j, Y', strtotime($application['date_of_birth'])); ?></div>
                        <div><strong>Gender:</strong> <?php echo ucfirst($application['gender']); ?></div>
                        <div><strong>National ID:</strong> <?php echo htmlspecialchars($application['national_id']); ?></div>
                        <div><strong>Address:</strong> <?php echo htmlspecialchars($application['address']); ?></div>
                        <?php if ($application['phone_numbers']): ?>
                            <?php $phones = json_decode($application['phone_numbers'], true); ?>
                            <div><strong>Additional Phones:</strong> <?php echo htmlspecialchars(implode(', ', $phones)); ?></div>
                        <?php endif; ?>
                        <div><strong>Parents Status:</strong> 
                            <?php 
                            if ($application['parents_alive'] === 'yes') {
                                echo 'Both Alive';
                            } else {
                                $status = $application['parents_status'] ?? 'both_dead';
                                echo ucfirst(str_replace('_', ' ', $status));
                            }
                            ?>
                        </div>
                        <?php if ($application['father_name']): ?>
                            <div><strong>Father:</strong> <?php echo htmlspecialchars($application['father_name']); ?></div>
                        <?php endif; ?>
                        <?php if ($application['mother_name']): ?>
                            <div><strong>Mother:</strong> <?php echo htmlspecialchars($application['mother_name']); ?></div>
                        <?php endif; ?>
                        <div><strong>Next of Kin:</strong> <?php echo htmlspecialchars($application['next_of_kin_name']); ?> (<?php echo htmlspecialchars($application['next_of_kin_relationship']); ?>)</div>
                        <div><strong>Next of Kin Phone:</strong> <?php echo htmlspecialchars($application['next_of_kin_phone']); ?></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($officer_documents)): ?>
            <div class="card" style="margin-top: var(--spacing-xl);">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-file-upload"></i> Officer Documents (<?php echo count($officer_documents); ?>)</h2>
                </div>
                <div class="card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: var(--spacing-lg);">
                        <?php foreach ($officer_documents as $doc): 
                            $file_ext = strtolower(pathinfo($doc['file_name'], PATHINFO_EXTENSION));
                            $is_image = in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif']);
                            $absolute_path = resolveStoredFilePath($doc['file_path']);
                            $file_exists = $absolute_path !== null && file_exists($absolute_path);
                            $view_url = '../view_file.php?doc_id=' . $doc['document_id'] . '&user_id=' . $officer_id;
                            $download_url = '../view_file.php?doc_id=' . $doc['document_id'] . '&user_id=' . $officer_id . '&download=1';
                        ?>
                            <div class="document-card" style="background: white; border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: var(--spacing-lg); box-shadow: var(--shadow-sm);">
                                <div style="display: flex; align-items: start; gap: var(--spacing-md); margin-bottom: var(--spacing-md);">
                                    <div style="width: 48px; height: 48px; display: flex; align-items: center; justify-content: center; border-radius: var(--radius-sm); background: var(--light-gray); flex-shrink: 0;">
                                        <?php if ($is_image): ?>
                                            <i class="fas fa-image" style="color: var(--brand-blue); font-size: 1.5rem;"></i>
                                        <?php elseif ($file_ext === 'pdf'): ?>
                                            <i class="fas fa-file-pdf" style="color: var(--brand-red); font-size: 1.5rem;"></i>
                                        <?php else: ?>
                                            <i class="fas fa-file" style="color: var(--medium-gray); font-size: 1.5rem;"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div style="flex: 1; min-width: 0;">
                                        <strong style="display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-bottom: var(--spacing-xs); color: var(--dark-gray);"><?php echo htmlspecialchars($doc['file_name']); ?></strong>
                                        <small style="color: var(--medium-gray);"><?php echo htmlspecialchars($doc['document_category']); ?></small>
                                        <small style="color: var(--medium-gray); display: block;"><?php echo number_format($doc['file_size'] / 1024, 2); ?> KB</small>
                                    </div>
                                </div>
                                <?php if ($doc['description']): ?>
                                    <p style="font-size: 0.9rem; color: var(--medium-gray); margin: 0 0 var(--spacing-md) 0;"><?php echo htmlspecialchars($doc['description']); ?></p>
                                <?php endif; ?>
                                <?php if ($file_exists): ?>
                                    <div style="display: flex; gap: var(--spacing-sm);">
                                        <a href="<?php echo htmlspecialchars($view_url); ?>" target="_blank" class="btn btn-sm btn-primary" style="flex: 1; text-align: center; text-decoration: none;">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <a href="<?php echo htmlspecialchars($download_url); ?>" class="btn btn-sm btn-outline" style="flex: 1; text-align: center; text-decoration: none;">
                                            <i class="fas fa-download"></i> Download
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div style="padding: var(--spacing-sm); background: #fee; border: 1px solid #fcc; border-radius: 4px;">
                                        <small style="color: #c33;"><i class="fas fa-exclamation-triangle"></i> File not found</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($officer_education)): ?>
            <div class="card" style="margin-top: var(--spacing-xl);">
                <div class="card-header">
                    <h2 class="card-title"><i class="fas fa-graduation-cap"></i> Education History</h2>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Level</th>
                                    <th>Institution</th>
                                    <th>Year Completed</th>
                                    <th>Proof Document</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($officer_education as $edu): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($edu['education_level']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($edu['institution'] ?: 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($edu['year_completed'] ?: 'N/A'); ?></td>
                                        <td>
                                            <?php if ($edu['document_path']): 
                                                $doc_path = resolveStoredFilePath($edu['document_path']);
                                                if ($doc_path && file_exists($doc_path)):
                                                    $view_url = '../view_file.php?path=' . urlencode($edu['document_path']);
                                            ?>
                                                <a href="<?php echo htmlspecialchars($view_url); ?>" target="_blank" class="btn btn-sm btn-primary" style="text-decoration: none;">
                                                    <i class="fas fa-file"></i> View Document
                                                </a>
                                            <?php else: ?>
                                                <span style="color: var(--medium-gray);">Document not found</span>
                                            <?php endif; ?>
                                            <?php else: ?>
                                                <span style="color: var(--medium-gray);">No document uploaded</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function toggleEdit() {
            const form = document.getElementById('editForm');
            const display = document.getElementById('infoDisplay');
            const btn = document.getElementById('editToggleBtn');
            
            if (form.style.display === 'none') {
                form.style.display = 'block';
                display.style.display = 'none';
                btn.innerHTML = '<i class="fas fa-times"></i> Cancel';
            } else {
                form.style.display = 'none';
                display.style.display = 'grid';
                btn.innerHTML = '<i class="fas fa-edit"></i> Edit Information';
            }
        }
    </script>
</body>
</html>