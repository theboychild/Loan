<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdmin();

// Ensure profile_picture column exists before rendering or updating officers
if (function_exists('ensureUsersProfilePictureColumn')) {
    ensureUsersProfilePictureColumn();
}

$errors = [];
$success = false;
$user_id = $_SESSION['user_id'];

// Handle approve/reject POST from approval modal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['officer_id'])) {
    $officer_id = (int)$_POST['officer_id'];
    $action_type = sanitize($_POST['action']);
    $admin_note = sanitize($_POST['admin_note'] ?? '');

    try {
        // Ensure the officer exists
        $stmt = $pdo->prepare("SELECT user_id, username, email FROM users WHERE user_id = ? AND user_type = 'officer'");
        $stmt->execute([$officer_id]);
        $officer = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($officer) {
            if ($action_type === 'approve') {
                $pdo->prepare("UPDATE users SET is_active = 1 WHERE user_id = ? AND user_type = 'officer'")->execute([$officer_id]);
                // Send a system notification to the officer informing them their account was approved
                sendNotification($officer_id, 'Account Approved', "Hello {$officer['username']}, your officer account has been approved by admin. {$admin_note}", 'system');
                logAudit($user_id, 'Approve Officer', 'users', $officer_id, null, ['note' => $admin_note]);
                $_SESSION['message'] = 'Officer approved successfully.';
            } elseif ($action_type === 'reject') {
                // Keep account inactive and optionally mark application rejected
                $pdo->prepare("UPDATE users SET is_active = 0 WHERE user_id = ? AND user_type = 'officer'")->execute([$officer_id]);
                // Try to mark application state if column exists
                try {
                    $pdo->prepare("UPDATE officer_applications SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW(), admin_note = ? WHERE user_id = ?")->execute([$user_id, $admin_note, $officer_id]);
                } catch (Exception $e) {
                    // ignore if table/columns don't exist
                }
                // Send a system notification about the rejection
                sendNotification($officer_id, 'Account Rejected', "Hello {$officer['username']}, your officer application was rejected by admin. {$admin_note}", 'system');
                logAudit($user_id, 'Reject Officer', 'users', $officer_id, null, ['note' => $admin_note]);
                $_SESSION['message'] = 'Officer rejected.';
            }
        }
    } catch (PDOException $e) {
        $errors[] = 'Error processing approval: ' . $e->getMessage();
    }

    // Refresh to reflect changes
    header('Location: officers.php');
    exit();
}

// Get all officers
$officers = [];
try {
    // Use a straightforward query to list officers to avoid compatibility issues with complex aggregates
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_type = 'officer' ORDER BY username");
    $stmt->execute();
    $officers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Ensure loan stat keys exist for the UI (set to 0 by default)
    foreach ($officers as &$o) {
        $o['total_loans'] = 0;
        $o['approved_loans'] = 0;
        $o['pending_loans'] = 0;
        try {
            $stmt_lang = $pdo->prepare("SELECT languages FROM officer_applications WHERE user_id = ? LIMIT 1");
            $stmt_lang->execute([$o['user_id']]);
            $lang_row = $stmt_lang->fetch(PDO::FETCH_ASSOC);
            $o['languages'] = $lang_row ? $lang_row['languages'] : '';
        } catch (Exception $e) { $o['languages'] = ''; }
    }
    unset($o);
} catch (PDOException $e) {
    // Non-fatal: fall back to empty list
    $officers = [];
}

if (isset($_GET['generate_code']) && isset($_GET['id'])) {
    $officer_id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT user_id, username, email FROM users WHERE user_id = ? AND user_type = 'officer'");
        $stmt->execute([$officer_id]);
        $officer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($officer) {
            $reset_code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            $code_expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
            
            try {
                $pdo->exec("
                    CREATE TABLE IF NOT EXISTS password_reset_codes (
                        user_id INT PRIMARY KEY,
                        reset_code VARCHAR(6) NOT NULL,
                        expires_at DATETIME NOT NULL,
                        created_by INT,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
                        FOREIGN KEY (created_by) REFERENCES users(user_id) ON DELETE SET NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
            } catch (PDOException $e) {
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO password_reset_codes (user_id, reset_code, expires_at, created_by)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    reset_code = VALUES(reset_code),
                    expires_at = VALUES(expires_at),
                    created_by = VALUES(created_by),
                    created_at = NOW()
            ");
            $stmt->execute([$officer_id, $reset_code, $code_expires, $user_id]);
            
            sendNotification($officer_id, 'Password Reset Code', "Your password reset code is: $reset_code. This code expires in 24 hours.", 'system');
            
            logAudit($user_id, 'Generate Password Reset Code', 'users', $officer_id, null, ['code' => $reset_code]);
            $_SESSION['reset_code_generated'] = "Password reset code for {$officer['username']}: $reset_code";
            header("Location: officers.php?code_generated=1&officer_id=$officer_id");
            exit();
        }
    } catch (PDOException $e) {
        $errors[] = "Error generating code: " . $e->getMessage();
    }
}

if (isset($_GET['toggle_password']) && isset($_GET['id'])) {
    $officer_id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT can_change_password FROM users WHERE user_id = ? AND user_type = 'officer'");
        $stmt->execute([$officer_id]);
        $officer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($officer) {
            $new_value = $officer['can_change_password'] == 1 ? 0 : 1;
            $stmt = $pdo->prepare("UPDATE users SET can_change_password = ? WHERE user_id = ? AND user_type = 'officer'");
            $stmt->execute([$new_value, $officer_id]);
            
            logAudit($user_id, 'Toggle Password Change Permission', 'users', $officer_id, null, ['can_change_password' => $new_value]);
            header("Location: officers.php?success=toggle");
            exit();
        }
    } catch (PDOException $e) {
        $errors[] = "Error updating permission: " . $e->getMessage();
    }
}

// Handle toggle active status
if (isset($_GET['toggle_active']) && isset($_GET['id'])) {
    $officer_id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT is_active FROM users WHERE user_id = ? AND user_type = 'officer'");
        $stmt->execute([$officer_id]);
        $officer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($officer) {
            $new_value = $officer['is_active'] == 1 ? 0 : 1;
            $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE user_id = ? AND user_type = 'officer'");
            $stmt->execute([$new_value, $officer_id]);
            
            logAudit($user_id, 'Toggle Officer Status', 'users', $officer_id, null, ['is_active' => $new_value]);
            header("Location: officers.php?success=status");
            exit();
        }
    } catch (PDOException $e) {
        $errors[] = "Error updating status: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Officers - <?php echo APP_NAME; ?></title>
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
                    <h1><i class="fas fa-user-tie"></i> Manage Officers</h1>
                    <p>View and manage all loan officers</p>
                </div>
            </div>
            
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <p>
                        <?php 
                        if ($_GET['success'] === 'toggle') {
                            echo "Password change permission updated successfully!";
                        } elseif ($_GET['success'] === 'status') {
                            echo "Officer status updated successfully!";
                        }
                        ?>
                    </p>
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
            
            <?php
            // Separate pending and approved officers
            $pending_officers = array_filter($officers, function($o) { return ($o['is_active'] ?? 1) == 0; });
            $active_officers = array_filter($officers, function($o) { return ($o['is_active'] ?? 1) == 1; });
            ?>
            
            <?php if (!empty($pending_officers)): ?>
                <div class="card" style="margin-bottom: var(--spacing-xl); border-left: 4px solid var(--warning-yellow);">
                    <div class="card-header" style="background: #fef3c7;">
                        <h2 class="card-title" style="color: #92400e;">
                            <i class="fas fa-hourglass-half"></i> Pending Officer Applications (<?php echo count($pending_officers); ?>)
                        </h2>
                        <p style="color: #b45309; margin: var(--spacing-sm) 0 0 0;">These officers need your approval to access the system.</p>
                    </div>
                    <div class="card-body" style="padding: var(--spacing-lg);">
                        <div class="officers-grid-modern">
                            <?php foreach ($pending_officers as $officer): 
                                $initials = strtoupper(substr($officer['username'], 0, 2));
                                $profile_pic = !empty($officer['profile_picture']) ? $officer['profile_picture'] : null;
                            ?>
                                <div class="officer-card-modern pending" style="display: flex; flex-direction: column; gap: var(--spacing-md); padding: var(--spacing-md); font-family: 'Century Gothic', Trebuchet MS, sans-serif;">
                                    <!-- Name and Status Badge on same line -->
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                        <h3 style="margin: 0; font-size: 18px; font-weight: 700; color: var(--dark-blue); flex: 1;"><?php echo htmlspecialchars($officer['username']); ?></h3>
                                        <span class="status-badge-smooth" style="border-radius: 20px; padding: 4px 10px; font-size: 11px; font-weight: 600; background: var(--warning-yellow); color: #92400e; white-space: nowrap; flex-shrink: 0; margin-left: var(--spacing-sm);">
                                            <i class="fas fa-hourglass-half"></i> Pending
                                        </span>
                                    </div>
                                    
                                    <!-- Contact Info -->
                                    <div style="font-size: 12px; color: var(--medium-gray);">
                                        <span><?php echo htmlspecialchars($officer['email']); ?></span>
                                        <span style="margin: 0 var(--spacing-xs);">•</span>
                                        <span><?php echo htmlspecialchars($officer['phone'] ?? 'N/A'); ?></span>
                                    </div>
                                    
                                    <!-- Action Buttons -->
                                    <div style="display: flex; gap: var(--spacing-sm); flex-wrap: wrap; margin-top: var(--spacing-sm); justify-content: flex-start;">
                                        <button onclick="openApprovalModal(<?php echo $officer['user_id']; ?>, true)" class="btn btn-success btn-card">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                        <button onclick="openApprovalModal(<?php echo $officer['user_id']; ?>, false)" class="btn btn-danger btn-card">
                                            <i class="fas fa-times"></i> Reject
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (empty($officers)): ?>
                <div class="empty-state">
                    <i class="fas fa-user-tie"></i>
                    <h3>No Officers Found</h3>
                    <p>No loan officers have been registered yet.</p>
                </div>
            <?php elseif (!empty($active_officers)): ?>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-check-circle"></i> Approved Officers (<?php echo count($active_officers); ?>)</h2>
                    </div>
                    <div class="card-body" style="padding: var(--spacing-lg);">
                <div class="officers-grid-modern">
                    <?php foreach ($active_officers as $officer): 
                                        $initials = strtoupper(substr($officer['username'], 0, 2));
                                        $can_change_password = isset($officer['can_change_password']) ? $officer['can_change_password'] : 0;
                                        $profile_pic = !empty($officer['profile_picture']) ? $officer['profile_picture'] : null;
                                        $visible_password = null;
                                        if (!empty($officer['password_visible'])) {
                                            $visible_password = decryptForAdmin($officer['password_visible']);
                                        }
                    ?>
                        <div class="officer-card-modern active" style="display: flex; flex-direction: column; gap: var(--spacing-md); padding: var(--spacing-md); font-family: 'Century Gothic', Trebuchet MS, sans-serif;">
                            <!-- Name and Status Badge on same line -->
                            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                <h3 style="margin: 0; font-size: 18px; font-weight: 700; color: var(--dark-blue); flex: 1;"><?php echo htmlspecialchars($officer['username']); ?></h3>
                                <span class="status-badge-smooth status-active" style="border-radius: 20px; padding: 4px 10px; font-size: 11px; font-weight: 600; white-space: nowrap; flex-shrink: 0; margin-left: var(--spacing-sm);">
                                    <i class="fas fa-check"></i> Active
                                </span>
                            </div>
                            
                            <!-- Contact Info -->
                            <div style="font-size: 12px; color: var(--medium-gray);">
                                <span><?php echo htmlspecialchars($officer['email']); ?></span>
                                <span style="margin: 0 var(--spacing-xs);">•</span>
                                <span><?php echo htmlspecialchars($officer['phone'] ?? 'N/A'); ?></span>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div style="display: flex; gap: var(--spacing-xs); flex-wrap: nowrap; margin-top: var(--spacing-sm); justify-content: space-between;">
                                <a href="officer_account.php?id=<?php echo $officer['user_id']; ?>" class="btn btn-primary btn-card" style="flex: 1;">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <a href="officers.php?toggle_active=1&id=<?php echo $officer['user_id']; ?>" 
                                   class="btn btn-danger btn-card" style="flex: 1;"
                                   onclick="return confirm('Deactivate this officer?');">
                                    <i class="fas fa-ban"></i> Deactivate
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Sidebar toggle functionality
        
        // Restore sidebar state on page load
        document.addEventListener('DOMContentLoaded', function() {
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (isCollapsed) {
                document.querySelector('.admin-container').classList.add('sidebar-collapsed');
            }
        });
    </script>

    <!-- Approval Modal -->
    <div id="approvalModal" style="display:none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1200; align-items: center; justify-content: center;">
        <div style="background: white; max-width:520px; width: 94%; margin: auto; padding: 24px; border-radius: 8px;">
            <h2 id="approvalTitle"><i class="fas fa-check-circle"></i> Review Officer Application</h2>
            <p id="approvalNote">You are about to take action on this officer application.</p>
            <form id="approvalForm" method="POST" style="margin-top: 12px;">
                <input type="hidden" name="action" id="approvalAction" value="approve">
                <input type="hidden" name="officer_id" id="approvalOfficerId" value="0">
                <div class="form-group">
                    <label for="admin_note">Optional note to send to officer</label>
                    <textarea id="admin_note" name="admin_note" class="form-control" rows="4" placeholder="Provide reason for rejection or welcome note on approval (optional)"></textarea>
                </div>
                <div style="display:flex; gap: 8px; justify-content: flex-end; margin-top: 12px;">
                    <button type="button" onclick="closeApprovalModal()" class="btn btn-outline">Cancel</button>
                    <button type="submit" class="btn btn-success" id="approvalSubmit">Confirm</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openApprovalModal(id, approve) {
            const modal = document.getElementById('approvalModal');
            const title = document.getElementById('approvalTitle');
            const note = document.getElementById('approvalNote');
            const action = document.getElementById('approvalAction');
            const officerId = document.getElementById('approvalOfficerId');
            const submit = document.getElementById('approvalSubmit');

            officerId.value = id;
            if (approve) {
                title.innerHTML = '<i class="fas fa-check-circle"></i> Approve Officer';
                note.textContent = 'Approving will activate the officer account and notify them via system notification.';
                action.value = 'approve';
                submit.classList.remove('btn-danger');
                submit.classList.add('btn-success');
                submit.textContent = 'Approve Officer';
            } else {
                title.innerHTML = '<i class="fas fa-times-circle"></i> Reject Officer';
                note.textContent = 'Rejecting will keep the account inactive and send a notification to the officer with your note.';
                action.value = 'reject';
                submit.classList.remove('btn-success');
                submit.classList.add('btn-danger');
                submit.textContent = 'Reject Officer';
            }

            modal.style.display = 'flex';
        }

        function closeApprovalModal() {
            const modal = document.getElementById('approvalModal');
            modal.style.display = 'none';
            document.getElementById('admin_note').value = '';
        }

        // Handle approval form submit via fetch
        document.getElementById('approvalForm').addEventListener('submit', function(e){
            e.preventDefault();
            const form = e.target;
            const data = new FormData(form);

            fetch(window.location.pathname + window.location.search, {
                method: 'POST',
                body: data,
                credentials: 'same-origin'
            }).then(r => r.text()).then(html => {
                // location.reload(); // Auto-reload removed
                window.location.href = window.location.pathname + window.location.search;
            }).catch(err => {
                alert('Error processing request: ' + err.message);
            });
        });
    </script>
</body>
</html>

