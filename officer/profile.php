<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireOfficer();

// Profile pictures removed: no schema changes required.

$user_id = $_SESSION['user_id'];
$errors = [];
$success = false;

// Fetch current user
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? AND user_type = 'officer'");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        header('Location: dashboard.php');
        exit();
    }
    
    // Fetch languages from officer_applications
    try {
        $stmt_lang = $pdo->prepare("SELECT languages FROM officer_applications WHERE user_id = ? LIMIT 1");
        $stmt_lang->execute([$user_id]);
        $lang_row = $stmt_lang->fetch(PDO::FETCH_ASSOC);
        $user['languages'] = $lang_row ? $lang_row['languages'] : '';
    } catch (Exception $e) {
        $user['languages'] = '';
    }
} catch (PDOException $e) {
    $errors[] = 'Error loading profile.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize_input($_POST['username'] ?? $user['username']);
    $email = sanitize_input($_POST['email'] ?? $user['email']);
    $phone = sanitize_input($_POST['phone'] ?? $user['phone']);
    $languages = sanitize_input($_POST['languages'] ?? $user['languages'] ?? '');

    if (empty($username)) $errors[] = 'Full name is required.';
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';
    if (empty($phone)) $errors[] = 'Phone is required.';
    elseif (!validatePhone($phone)) $errors[] = 'Invalid phone number.';

    // Profile picture handling removed.

    if (empty($errors)) {
        try {
            // Capture old values
            $old = ['username' => $user['username'], 'email' => $user['email'], 'phone' => $user['phone']];

            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, phone = ? WHERE user_id = ? AND user_type = 'officer'");
            $stmt->execute([$username, $email, $phone, $user_id]);
            // Update officer_applications.languages
            $stmt2 = $pdo->prepare("UPDATE officer_applications SET languages = ? WHERE user_id = ?");
            $stmt2->execute([$languages, $user_id]);

            $new = ['username' => $username, 'email' => $email, 'phone' => $phone];
            logAudit($user_id, 'Update Profile', 'users', $user_id, $old, $new);

            // Notify active admins about profile update
            try {
                $admins_stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_type = 'admin' AND is_active = 1");
                $admins_stmt->execute();
                $admins = $admins_stmt->fetchAll(PDO::FETCH_COLUMN);
                $msg = "Officer {$username} (ID: {$user_id}) updated their profile.";
                foreach ($admins as $aid) {
                    sendNotification($aid, 'Officer Profile Updated', $msg, 'system', $user_id);
                }
            } catch (Exception $e) {
                // ignore notification failures
            }

            $success = true;
            // refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $errors[] = 'Error updating profile: ' . $e->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <?php include '../includes/theme_support.php'; ?>
</head>
<body class="theme-<?php echo $current_theme; ?>">
    <div class="officer-container">
        <?php 
        $user_type = 'officer'; $app_name = APP_NAME; $app_version = APP_VERSION; $base_path = '../';
        include '../includes/sidebar_template.php'; 
        ?>
        <div class="officer-main">
            <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-start;">
                <div>
                    <h1><i class="fas fa-user"></i> My Profile</h1>
                    <p>View and edit your profile information</p>
                </div>
                <!-- Profile pictures removed -->
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $err): ?>
                        <p><?php echo htmlspecialchars($err); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">Profile updated successfully.</div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Profile</h2></div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="username">Full Name</label>
                                <input type="text" name="username" id="username" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>">
                            </div>
                            <div class="form-group">
                                <label for="phone">Phone</label>
                                <input type="text" name="phone" id="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="languages">Languages</label>
                                <input type="text" name="languages" id="languages" class="form-control" value="<?php echo htmlspecialchars($languages); ?>" placeholder="e.g., English, Luganda, Swahili">
                            </div>
                        </div>
                        <!-- Profile photo input removed -->
                        <div style="display:flex; gap: .5rem; justify-content:flex-end; margin-top:var(--spacing-md);">
                            <a href="dashboard.php" class="btn btn-outline">Cancel</a>
                            <button type="submit" class="btn btn-primary">Save Profile</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
