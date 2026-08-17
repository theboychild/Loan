<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdmin();

$user_id = $_SESSION['user_id'];
$errors = [];
$success = false;

// Load users for compose selection (not fatal)
$all_users = [];
try {
    $stmt = $pdo->query("SELECT user_id, username, email, user_type FROM users WHERE is_active = 1 ORDER BY user_type, username");
    $all_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // ignore
}

// Mark single notification as read
if (isset($_GET['mark_read']) && isset($_GET['id'])) {
    $notification_id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $user_id]);
        header("Location: notifications.php?marked=1");
        exit();
    } catch (PDOException $e) {
        $errors[] = "Error marking notification as read: " . $e->getMessage();
    }
}

// Mark all as read
if (isset($_GET['mark_all_read'])) {
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        header("Location: notifications.php?marked_all=1");
        exit();
    } catch (PDOException $e) {
        $errors[] = "Error marking all notifications as read: " . $e->getMessage();
    }
}

// Handle deletion of a notification (user can delete their own notifications)
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $notification_id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE notification_id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $user_id]);
        header("Location: notifications.php?deleted=1");
        exit();
    } catch (PDOException $e) {
        $errors[] = "Error deleting notification: " . $e->getMessage();
    }
}

// Handle admin reply to notifications (non-system only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message']) && isset($_POST['notification_id'])) {
    $notification_id = (int)$_POST['notification_id'];
    $reply_message = sanitize($_POST['reply_message'] ?? '');
    
    if (empty($reply_message)) {
        $errors[] = 'Reply message cannot be empty';
    } else {
        try {
            // Verify notification exists and belongs to this user (recipient)
            $stmt = $pdo->prepare("SELECT notification_id, notification_type FROM notifications WHERE notification_id = ? AND user_id = ?");
            $stmt->execute([$notification_id, $user_id]);
            $notification = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$notification) {
                $errors[] = 'Notification not found';
            } elseif (in_array(strtolower($notification['notification_type']), ['system', 'loan', 'payment'])) {
                $errors[] = 'Cannot reply to this notification type';
            } else {
                // Create notification_replies table if it doesn't exist
                try {
                    $pdo->exec("
                        CREATE TABLE IF NOT EXISTS notification_replies (
                            reply_id INT AUTO_INCREMENT PRIMARY KEY,
                            notification_id INT NOT NULL,
                            from_user_id INT NOT NULL,
                            reply_message TEXT NOT NULL,
                            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            FOREIGN KEY (notification_id) REFERENCES notifications(notification_id) ON DELETE CASCADE,
                            FOREIGN KEY (from_user_id) REFERENCES users(user_id) ON DELETE CASCADE
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                    ");
                } catch (PDOException $e) {
                    // Table might already exist
                }
                
                // Insert the reply
                $stmt = $pdo->prepare("
                    INSERT INTO notification_replies (notification_id, from_user_id, reply_message)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$notification_id, $user_id, $reply_message]);
                
                // Log audit
                logAudit($user_id, 'Reply to Notification', 'notifications', $notification_id, null, ['message' => $reply_message]);
                
                $_SESSION['reply_sent'] = true;
                header("Location: notifications.php?replied=1");
                exit();
            }
        } catch (PDOException $e) {
            $errors[] = "Error sending reply: " . $e->getMessage();
        }
    }
}

// Handle admin sending notifications from this page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_notification'])) {
    $recipient_type = $_POST['recipient_type'] ?? 'all';
    $selected_users = $_POST['selected_users'] ?? [];
    $title = sanitize($_POST['title'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $notification_type = $_POST['notification_type'] ?? 'system';

    if (empty($title)) $errors[] = 'Title is required';
    if (empty($message)) $errors[] = 'Message is required';
    if ($recipient_type === 'selected' && empty($selected_users)) $errors[] = 'Please select at least one recipient';

    if (empty($errors)) {
        $sent_count = 0;
        try {
            if ($recipient_type === 'all') {
                $stmt = $pdo->query("SELECT user_id FROM users WHERE is_active = 1");
                $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
            } elseif ($recipient_type === 'officers') {
                $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_type = 'officer' AND is_active = 1");
                $stmt->execute();
                $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
            } elseif ($recipient_type === 'customers') {
                $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_type = 'customer' AND is_active = 1");
                $stmt->execute();
                $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
            } else {
                $users = array_map('intval', $selected_users);
            }

            if (empty($users)) {
                $errors[] = 'No recipients found for the selected recipient type.';
            } else {
                foreach ($users as $recipient_user_id) {
                    if (empty($recipient_user_id) || !is_numeric($recipient_user_id)) continue;
                    $user_check = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ?");
                    $user_check->execute([$recipient_user_id]);
                    if (!$user_check->fetch()) continue;

                    $ok = sendNotification($recipient_user_id, $title, $message, $notification_type, $user_id);
                    if ($ok) $sent_count++;
                }

                logAudit($user_id, 'Send Notification', 'notifications', null, null, [
                    'recipient_type' => $recipient_type,
                    'recipient_count' => $sent_count,
                    'title' => $title
                ]);

                $success = true;
                $success_message = "Notification sent to $sent_count user(s)";
            }
        } catch (PDOException $e) {
            $errors[] = 'Error sending notification: ' . $e->getMessage();
        }
    }
}

// Handle reply submission (block replies to system notifications in functions.php)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message'], $_POST['notification_id'])) {
    $notification_id = (int)$_POST['notification_id'];
    $reply_message = trim($_POST['reply_message']);

    if (!empty($reply_message)) {
        $result = sendNotificationReply($notification_id, $user_id, $reply_message);
        if ($result && $result['success']) {
            header("Location: notifications.php?replied=1");
            exit();
        } else {
            $errors[] = $result['message'] ?? "Error sending reply";
        }
    }
}

// Compose prefill from GET (e.g., ?compose=1&to=123)
$show_compose = false;
$compose_recipient = null;
$compose_recipient_type = 'selected';
if (isset($_GET['compose']) && $_GET['compose']) {
    $show_compose = true;
    if (isset($_GET['to']) && is_numeric($_GET['to'])) {
        $compose_recipient = (int)$_GET['to'];
        $compose_selected_users = [$compose_recipient];
    }
}

// Get notifications categorized: new (unread), recent, older
$notifications = [];
$unread_count = 0;
$new_notifications = [];
$recent_notifications = [];
$older_notifications = [];

try {
    $unread_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $unread_stmt->execute([$user_id]);
    $unread_count = $unread_stmt->fetchColumn() ?: 0;

    $stmt = $pdo->prepare("SELECT n.*, sender.username as sender_username FROM notifications n LEFT JOIN users sender ON n.sender_id = sender.user_id WHERE n.user_id = ? AND n.is_read = 0 ORDER BY n.created_at DESC LIMIT 20");
    $stmt->execute([$user_id]);
    $new_notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT n.*, sender.username as sender_username FROM notifications n LEFT JOIN users sender ON n.sender_id = sender.user_id WHERE n.user_id = ? ORDER BY n.created_at DESC LIMIT 20");
    $stmt->execute([$user_id]);
    $recent_notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT n.*, sender.username as sender_username FROM notifications n LEFT JOIN users sender ON n.sender_id = sender.user_id WHERE n.user_id = ? AND n.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY) ORDER BY n.created_at DESC LIMIT 100");
    $stmt->execute([$user_id]);
    $older_notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Notification retrieval error: " . $e->getMessage());
    $errors[] = "Error loading notifications: " . $e->getMessage();
}

// If this is the full page view (not the AJAX list), mark all unread notifications as read for this user
$did_mark_notifications = false;
if (empty($_GET['ajax_list'])) {
    try {
        $mark = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
        $mark->execute([$user_id]);
        $did_mark_notifications = true;
        // reflect in local arrays
        foreach ($new_notifications as &$n) { $n['is_read'] = 1; }
        foreach ($recent_notifications as &$n) { $n['is_read'] = 1; }
        $unread_count = 0;
    } catch (PDOException $e) {
        error_log('Failed to mark notifications as read on view: ' . $e->getMessage());
    }
}

// For backward-compatibility the page renders $notifications; use recent_notifications
$notifications = $recent_notifications;

// If this is an AJAX request for the notifications list, return HTML fragment only
if (isset($_GET['ajax_list']) && $_GET['ajax_list']) {
    ob_start();
    if (empty($recent_notifications)) {
        echo '<div class="card"><div class="card-body" style="text-align:center;padding:3rem;">';
        echo '<i class="fas fa-bell-slash" style="font-size:3rem;color:var(--medium-gray);margin-bottom:1rem;"></i>';
        echo '<h3 style="color:var(--medium-gray);">No Notifications</h3>';
        echo '<p style="color:var(--medium-gray);">You don\'t have any notifications yet.</p>';
        echo '</div></div>';
    } else {
        echo '<div class="card"><div class="card-body"><div class="notifications-list">';
        foreach ($recent_notifications as $notification) {
            $replies = getNotificationReplies($notification['notification_id']);
            ?>
            <div class="notification-item <?php echo $notification['is_read'] == 0 ? 'unread' : ''; ?>" style="margin-bottom:16px;padding:12px;border:1px solid var(--border-light);border-radius:8px;background:var(--light-gray);">
                <div class="notification-content">
                    <div class="notification-header" style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px;">
                        <h3 class="notification-title" style="margin:0;font-size:16px;font-weight:600;"><?php echo htmlspecialchars($notification['title']); ?></h3>
                        <?php if ($notification['is_read'] == 0): ?>
                            <span class="notification-badge" style="background:#0ea5e9;color:white;padding:2px 8px;border-radius:4px;font-size:11px;">New</span>
                        <?php endif; ?>
                    </div>
                    <div style="margin-top:8px;">
                        <a href="notifications.php?delete=1&id=<?php echo $notification['notification_id']; ?>" class="btn btn-sm btn-danger" title="Delete"><i class="fas fa-trash"></i> Delete</a>
                    </div>
                    <div class="notification-meta" style="display:flex;flex-wrap:wrap;gap:12px;margin-bottom:10px;font-size:13px;color:var(--medium-gray);">
                        <span class="notification-type"><?php echo ucfirst($notification['notification_type']); ?></span>
                        <?php if (!empty($notification['sender_username'])): ?>
                            <span class="notification-sender"><i class="fas fa-user"></i> From: <?php echo htmlspecialchars($notification['sender_username']); ?></span>
                        <?php endif; ?>
                        <span class="notification-date"><i class="fas fa-clock"></i> <?php echo formatDate($notification['created_at'], 'M j, Y g:i A'); ?></span>
                    </div>
                    <p class="notification-message" style="margin:10px 0;line-height:1.5;"><?php echo nl2br(htmlspecialchars($notification['message'])); ?></p>

                    <?php if (!empty($replies)): ?>
                        <div class="notification-replies" style="margin-top:12px;padding:12px;border-radius:6px;background:#fff; border:1px solid var(--border-light);">
                            <?php foreach ($replies as $r): ?>
                                <div class="reply-item" style="margin-bottom:8px;">
                                    <div style="font-size:13px;color:var(--dark-gray);"><strong><?php echo htmlspecialchars($r['from_username']); ?></strong> <small style="color:var(--medium-gray);"><?php echo formatDate($r['created_at'], 'M j, Y g:i A'); ?></small></div>
                                    <div style="margin-top:4px;color:var(--dark-gray);font-size:14px;"><?php echo nl2br(htmlspecialchars($r['reply_message'])); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="notification-actions" style="margin-top:10px;display:flex;gap:8px;">
                    <?php if ($notification['is_read'] == 0): ?>
                        <a href="notifications.php?mark_read=1&id=<?php echo $notification['notification_id']; ?>" class="btn btn-sm btn-outline" title="Mark as read"><i class="fas fa-check"></i> Mark as read</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php
        }
        echo '</div></div></div>';
    }
    $html = ob_get_clean();
    echo $html;
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - <?php echo APP_NAME; ?></title>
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
        $unread_count = $unread_count ?? 0;
        include '../includes/sidebar_template.php'; 
        ?>
        
        <div class="admin-main">
            <div class="page-header" style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
                <div>
                    <h1><i class="fas fa-bell"></i> Notifications</h1>
                    <p>View your notifications</p>
                </div>
                <div style="display:flex; gap:8px; align-items:center;">
                    <a href="?compose=1" id="openComposeBtn" class="btn btn-outline" style="display:inline-flex; align-items:center; gap:8px;">
                        <i class="fas fa-plus-circle"></i> New Notification
                    </a>
                    <?php if ($unread_count > 0): ?>
                        <a href="notifications.php?mark_all_read=1" class="btn btn-primary">
                            <i class="fas fa-check-double"></i> Mark All as Read
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (isset($_GET['marked'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <p>Notification marked as read.</p>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['deleted'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <p>Notification deleted successfully.</p>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['replied'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <p>Reply sent successfully.</p>
                </div>
            <?php endif; ?>
            
            <!-- Compose Panel (Admin-only) -->
            <?php if (isset($user_type) && $user_type === 'admin'): ?>
                <div id="composePanel" class="card" style="display: <?php echo $show_compose ? 'block' : 'none'; ?>; margin-bottom: var(--spacing-md);">
                    <div class="card-header">
                        <h2 class="card-title"><i class="fas fa-paper-plane"></i> Compose Notification</h2>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($success) && isset($success_message)): ?>
                            <div class="alert alert-success">
                                <p><?php echo htmlspecialchars($success_message); ?></p>
                            </div>
                        <?php endif; ?>
                        <div id="composeMessage"></div>
                        <form method="POST" id="composeForm">
                            <div class="form-group">
                                <label>Recipient</label>
                                <div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:8px;">
                                    <label style="display:flex; align-items:center; gap:8px;"><input type="radio" name="recipient_type" value="all" <?php echo empty($compose_recipient) ? 'checked' : ''; ?>> All Users</label>
                                    <label style="display:flex; align-items:center; gap:8px;"><input type="radio" name="recipient_type" value="officers"> All Officers</label>
                                    <label style="display:flex; align-items:center; gap:8px;"><input type="radio" name="recipient_type" value="customers"> All Customers</label>
                                    <label style="display:flex; align-items:center; gap:8px;"><input type="radio" name="recipient_type" value="selected" <?php echo isset($compose_recipient) ? 'checked' : ''; ?>> Selected Users</label>
                                </div>
                                <div id="composeUserList" style="display: <?php echo isset($compose_recipient) ? 'block' : 'none'; ?>; margin-top:12px; max-height:220px; overflow:auto; border:1px solid var(--border-light); padding:8px; border-radius:6px; background:var(--light-gray);">
                                    <?php foreach ($all_users as $u): ?>
                                        <label style="display:flex; align-items:center; gap:8px; padding:6px; border-bottom:1px solid rgba(0,0,0,0.03);">
                                            <input type="checkbox" name="selected_users[]" value="<?php echo $u['user_id']; ?>" <?php echo (isset($compose_selected_users) && in_array($u['user_id'], $compose_selected_users)) ? 'checked' : ''; ?>>
                                            <span style="flex:1;"><?php echo htmlspecialchars($u['username']); ?> <small style="color:var(--medium-gray);">(<?php echo htmlspecialchars($u['user_type']); ?>)</small></span>
                                            <small style="color:var(--medium-gray);"><?php echo htmlspecialchars($u['email']); ?></small>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="notification_type">Notification Type</label>
                                <select name="notification_type" id="notification_type" class="form-control">
                                    <option value="system">System</option>
                                    <option value="loan">Loan</option>
                                    <option value="payment">Payment</option>
                                    <option value="reminder">Reminder</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="title">Title</label>
                                <input type="text" name="title" id="title" class="form-control" required maxlength="100" placeholder="Enter notification title">
                            </div>

                            <div class="form-group">
                                <label for="message">Message</label>
                                <textarea name="message" id="message" class="form-control" required rows="5" placeholder="Enter notification message"></textarea>
                            </div>

                            <div class="form-group" style="display:flex; gap:8px;">
                                <button type="submit" name="send_notification" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send</button>
                                <button type="button" id="cancelCompose" class="btn btn-outline">Cancel</button>
                            </div>
                        </form>
                    </div>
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
            
            <?php if (empty($notifications)): ?>
                <div class="card">
                    <div class="card-body" style="text-align: center; padding: 3rem;">
                        <i class="fas fa-bell-slash" style="font-size: 3rem; color: var(--medium-gray); margin-bottom: 1rem;"></i>
                        <h3 style="color: var(--medium-gray);">No Notifications</h3>
                        <p style="color: var(--medium-gray);">You don't have any notifications yet.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <div class="notifications-list">
                            <?php foreach ($notifications as $notification): ?>
                                <div class="notification-item <?php echo $notification['is_read'] == 0 ? 'unread' : ''; ?>" style="margin-bottom: 16px; padding: 12px; border: 1px solid var(--border-light); border-radius: 8px; background: var(--light-gray);">
                                    <div class="notification-content">
                                        <div class="notification-header" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                                            <h3 class="notification-title" style="margin: 0; font-size: 16px; font-weight: 600;"><?php echo htmlspecialchars($notification['title']); ?></h3>
                                            <?php if ($notification['is_read'] == 0): ?>
                                                <span class="notification-badge" style="background: #0ea5e9; color: white; padding: 2px 8px; border-radius: 4px; font-size: 11px;">New</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="notification-meta" style="display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 10px; font-size: 13px; color: var(--medium-gray);">
                                            <span class="notification-type"><?php echo ucfirst($notification['notification_type']); ?></span>
                                            <?php if (!empty($notification['sender_username'])): ?>
                                                <span class="notification-sender">
                                                    <i class="fas fa-user"></i> From: <?php echo htmlspecialchars($notification['sender_username']); ?>
                                                </span>
                                            <?php endif; ?>
                                            <span class="notification-date">
                                                <i class="fas fa-clock"></i> <?php echo formatDate($notification['created_at'], 'M j, Y g:i A'); ?>
                                            </span>
                                        </div>
                                        <p class="notification-message" style="margin: 10px 0; line-height: 1.5;"><?php echo nl2br(htmlspecialchars($notification['message'])); ?></p>

                                        <?php
                                            // Render inline replies (if any)
                                            $replies = getNotificationReplies($notification['notification_id']);
                                            if (!empty($replies)):
                                        ?>
                                            <div class="notification-replies" style="margin-top:12px;padding:12px;border-radius:6px;background:#fff; border:1px solid var(--border-light);">
                                                <?php foreach ($replies as $r): ?>
                                                    <div class="reply-item" style="margin-bottom:8px;">
                                                        <div style="font-size:13px;color:var(--dark-gray);"><strong><?php echo htmlspecialchars($r['from_username']); ?></strong> <small style="color:var(--medium-gray);"><?php echo formatDate($r['created_at'], 'M j, Y g:i A'); ?></small></div>
                                                        <div style="margin-top:4px;color:var(--dark-gray);font-size:14px;">
                                                            <?php echo nl2br(htmlspecialchars($r['reply_message'])); ?>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Reply Form: hide for system, loan, and payment notifications -->
                                        <?php $ntype = isset($notification['notification_type']) ? strtolower($notification['notification_type']) : ''; ?>
                                        <?php if ($ntype === '' || !in_array($ntype, ['system','loan','payment'])): ?>
                                            <form method="POST" action="" style="margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border-light);">
                                                <input type="hidden" name="notification_id" value="<?php echo $notification['notification_id']; ?>">
                                                <div style="display: flex; gap: 8px; align-items: flex-end;">
                                                    <div style="flex: 1;">
                                                        <textarea name="reply_message" placeholder="Type your reply..." class="form-control" rows="2" style="font-size: 13px; resize: vertical;"></textarea>
                                                    </div>
                                                    <button type="submit" class="btn btn-sm btn-primary" style="white-space: nowrap;">
                                                        <i class="fas fa-reply"></i> Reply
                                                    </button>
                                                </div>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                    <div class="notification-actions" style="margin-top: 10px; display: flex; gap: 8px; align-items: center;">
                                        <?php if ($notification['is_read'] == 0): ?>
                                            <a href="notifications.php?mark_read=1&id=<?php echo $notification['notification_id']; ?>" class="btn btn-sm btn-outline" title="Mark as read">
                                                <i class="fas fa-check"></i> Mark as read
                                            </a>
                                        <?php endif; ?>
                                        <a href="notifications.php?delete=1&id=<?php echo $notification['notification_id']; ?>" class="btn btn-sm btn-danger" title="Delete notification">
                                            <i class="fas fa-trash"></i> Delete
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
        // Compose panel toggle and controls
        document.addEventListener('DOMContentLoaded', function(){
            var openBtn = document.getElementById('openComposeBtn');
            var panel = document.getElementById('composePanel');
            var cancel = document.getElementById('cancelCompose');
            var recipientRadios = document.querySelectorAll('input[name="recipient_type"]');
            var userList = document.getElementById('composeUserList');

            function updateUserListVisibility(){
                var selected = document.querySelector('input[name="recipient_type"]:checked').value;
                if(selected === 'selected') userList.style.display = 'block'; else userList.style.display = 'none';
            }

            if(openBtn){
                openBtn.addEventListener('click', function(e){
                    e.preventDefault();
                    if(panel.style.display === 'none' || panel.style.display === '') panel.style.display = 'block'; else panel.style.display = 'none';
                    setTimeout(function(){ window.scrollTo({ top: panel.offsetTop - 80, behavior: 'smooth' }); }, 120);
                });
            }

            if(cancel){
                cancel.addEventListener('click', function(){
                    if(panel) panel.style.display = 'none';
                });
            }

            recipientRadios.forEach(function(r){ r.addEventListener('change', updateUserListVisibility); });
            updateUserListVisibility();

            // AJAX submit for compose form
            var composeForm = document.getElementById('composeForm');
            var composeMessage = document.getElementById('composeMessage');
            var apiBase = '<?php echo $base_path; ?>';

            function showComposeMessage(type, text){
                if(!composeMessage) return;
                composeMessage.innerHTML = '<div class="alert alert-' + (type === 'success' ? 'success' : 'danger') + '">' + text + '</div>';
                setTimeout(function(){ if(composeMessage) composeMessage.innerHTML = ''; }, 8000);
            }

            function refreshUnreadBadge(){
                fetch(apiBase + 'api/get_unread_count.php', { credentials: 'same-origin' })
                    .then(function(r){ return r.json(); })
                    .then(function(j){
                        var count = parseInt(j.unread_count) || 0;
                        // find sidebar notifications link (href contains notifications.php)
                        var sidebarLinks = document.querySelectorAll('.sidebar-nav a');
                        sidebarLinks.forEach(function(a){
                            try{
                                var href = a.getAttribute('href') || '';
                                if(href.indexOf('notifications.php') !== -1){
                                    var badge = a.querySelector('.notification-badge');
                                    if(count > 0){
                                        if(!badge){ badge = document.createElement('span'); badge.className = 'notification-badge'; a.appendChild(badge); }
                                        badge.textContent = count;
                                    } else {
                                        if(badge) badge.remove();
                                    }
                                }
                            }catch(e){}
                        });
                    }).catch(function(){});
            }

            function refreshNotificationsList(){
                fetch('notifications.php?ajax_list=1', { credentials: 'same-origin' })
                    .then(function(r){ return r.text(); })
                    .then(function(html){
                        // replace the current card that contains .notifications-list
                        try{
                            var existing = document.querySelector('.card .notifications-list');
                            if(existing){
                                var card = existing.closest('.card');
                                if(card){
                                    card.outerHTML = html;
                                }
                            } else {
                                // insert after compose panel
                                var panel = document.getElementById('composePanel');
                                if(panel) panel.insertAdjacentHTML('afterend', html);
                            }
                        }catch(e){ console.error(e); }
                    }).catch(function(e){ console.error(e); });
            }

            if(composeForm){
                composeForm.addEventListener('submit', function(ev){
                    ev.preventDefault();
                    var fd = new FormData(composeForm);
                    // Ensure the send_notification flag is present
                    if(!fd.has('send_notification')) fd.append('send_notification', '1');
                    fetch(apiBase + 'api/send_notification_ajax.php', {
                        method: 'POST',
                        credentials: 'same-origin',
                        body: fd
                    }).then(function(r){ return r.json(); })
                      .then(function(j){
                          var ok = j && (j.status === 'success' || j.success === true);
                          if(ok){
                              showComposeMessage('success', j.message || ('Sent to ' + (j.sent_count || 0) + ' user(s)'));
                              composeForm.reset();
                              updateUserListVisibility();
                              refreshUnreadBadge();
                              refreshNotificationsList();
                          } else {
                              showComposeMessage('error', j.message || 'Error sending notification');
                          }
                      }).catch(function(err){
                          showComposeMessage('error', 'Error sending notification');
                      });
                });
            }

            // initial badge refresh in case count changed
            refreshUnreadBadge();

            // Delegated handler for mark-as-read links so we can do it via AJAX and update badge/list without reload
            document.addEventListener('click', function(evt){
                var a = evt.target.closest ? evt.target.closest('a') : null;
                if(!a) return;
                var href = a.getAttribute('href') || '';
                if(href.indexOf('mark_read=1') !== -1 || href.indexOf('mark_all_read') !== -1){
                    evt.preventDefault();
                    fetch(href, { credentials: 'same-origin' })
                        .then(function(){
                            // Refresh UI
                            refreshUnreadBadge();
                            refreshNotificationsList();
                            showComposeMessage('success', 'Updated read status');
                        }).catch(function(){
                            showComposeMessage('error', 'Failed to update read status');
                        });
                }
            });
        });
    </script>
    <?php if (!empty($did_mark_notifications)): ?>
    <script>
        try { localStorage.setItem('notifications_updated', Date.now()); } catch (e) {}
    </script>
    <?php endif; ?>
</body>
</html>
