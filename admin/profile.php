<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdmin();

// Profile pictures removed: no schema changes required.

$user_id = $_SESSION['user_id'];
$errors = [];
$success = false;

// Fetch current user
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? AND user_type = 'admin'");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        header('Location: dashboard.php');
        exit();
    }
} catch (PDOException $e) {
    $errors[] = 'Error loading profile.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? $user['username']);
    $email = sanitize($_POST['email'] ?? $user['email']);
    $phone = sanitize($_POST['phone'] ?? $user['phone']);
    $department = sanitize($_POST['department'] ?? $user['department'] ?? '');
    $about = sanitize($_POST['about'] ?? $user['about'] ?? '');

    if (empty($username)) $errors[] = 'Full name is required.';
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';
    if (empty($phone)) $errors[] = 'Phone is required.';
    elseif (!validatePhone($phone)) $errors[] = 'Invalid phone number.';

    // Profile picture handling removed.

    // Handle file uploads (documents)
    $files_uploaded = [];
    if (isset($_FILES['documents']) && is_array($_FILES['documents']['name'])) {
        $upload_dir = __DIR__ . '/../uploads/admin/' . $user_id . '/documents';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
        
        foreach ($_FILES['documents']['name'] as $key => $filename) {
            if ($_FILES['documents']['error'][$key] === UPLOAD_ERR_OK) {
                $file_size = $_FILES['documents']['size'][$key];
                if ($file_size > 10 * 1024 * 1024) {
                    $errors[] = 'File ' . htmlspecialchars($filename) . ' exceeds 10MB limit.';
                    continue;
                }
                
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $_FILES['documents']['tmp_name'][$key]);
                finfo_close($finfo);
                
                // Allow common document types
                $allowed_mimes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'image/jpeg', 'image/png'];
                if (!in_array($mime, $allowed_mimes)) {
                    $errors[] = 'File type not allowed for ' . htmlspecialchars($filename);
                    continue;
                }
                
                $safe_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
                $dest = $upload_dir . '/' . $safe_name;
                if (move_uploaded_file($_FILES['documents']['tmp_name'][$key], $dest)) {
                    $files_uploaded[] = 'uploads/admin/' . $user_id . '/documents/' . $safe_name;
                } else {
                    $errors[] = 'Failed to upload ' . htmlspecialchars($filename);
                }
            }
        }
    }

    if (empty($errors)) {
        try {
            // Capture old values
            $old = ['username' => $user['username'], 'email' => $user['email'], 'phone' => $user['phone']];

            // Build update dynamically depending on which columns exist in users table
            $cols = ['username' => $username, 'email' => $email, 'phone' => $phone];

            // Check optional columns and include them only if they exist
            try {
                $dept_col = $pdo->query("SHOW COLUMNS FROM users LIKE 'department'")->fetch();
                if ($dept_col) $cols['department'] = $department;
            } catch (PDOException $e) {
                // ignore
            }
            try {
                $about_col = $pdo->query("SHOW COLUMNS FROM users LIKE 'about'")->fetch();
                if ($about_col) $cols['about'] = $about;
            } catch (PDOException $e) {
                // ignore
            }

            // Build SQL
            $setParts = [];
            $params = [];
            foreach ($cols as $k => $v) {
                $setParts[] = "$k = ?";
                $params[] = $v;
            }
            $params[] = $user_id;

            $sql = "UPDATE users SET " . implode(', ', $setParts) . " WHERE user_id = ? AND user_type = 'admin'";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            $new = ['username' => $username, 'email' => $email, 'phone' => $phone];
            logAudit($user_id, 'Update Profile', 'users', $user_id, $old, $new);

            if (count($files_uploaded) > 0) {
                logAudit($user_id, 'Upload Documents', 'admin_documents', $user_id, [], $files_uploaded);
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

$languages = '';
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
    <div class="admin-container">
        <?php 
        $user_type = 'admin'; $app_name = APP_NAME; $app_version = APP_VERSION; $base_path = '../';
        include '../includes/sidebar_template.php'; 
        ?>
        <div class="admin-main">
            <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-start;">
                <div>
                    <h1><i class="fas fa-user"></i> Admin Profile</h1>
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
                <div class="card-header"><h2 class="card-title">Profile Information</h2></div>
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
                                <label for="department">Department</label>
                                <input type="text" name="department" id="department" class="form-control" value="<?php echo htmlspecialchars($user['department'] ?? ''); ?>" placeholder="e.g., Finance, Operations">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group" style="flex: 1;">
                                <label for="about">About</label>
                                <textarea name="about" id="about" class="form-control" rows="3" placeholder="Brief bio or description"><?php echo htmlspecialchars($user['about'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        <!-- Profile picture input removed -->
                        <div class="form-row">
                            <div class="form-group" style="flex: 1;">
                                <label for="documents">Upload Documents</label>
                                <input type="file" name="documents[]" id="documents" class="form-control" multiple accept=".pdf,.doc,.docx,.jpg,.png">
                                <small style="color: var(--medium-gray);">Accepted: PDF, DOC, DOCX, JPG, PNG (Max 10MB per file)</small>
                            </div>
                        </div>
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
