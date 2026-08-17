<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdmin();

$user_id = $_SESSION['user_id'];
$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$customer_id) {
    header('Location: customers.php');
    exit();
}

$customer = getCustomerById($customer_id);
if (!$customer) {
    header('Location: customers.php');
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = sanitize($_POST['customer_name'] ?? '');
    $national_id = sanitize($_POST['national_id'] ?? '');
    $date_of_birth = $_POST['date_of_birth'] ?? null;
    $gender = sanitize($_POST['gender'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $occupation = sanitize($_POST['occupation'] ?? '');
    $employer = sanitize($_POST['employer'] ?? '');
    $monthly_income = !empty($_POST['monthly_income']) ? floatval($_POST['monthly_income']) : null;

    $next_of_kin_name = sanitize($_POST['next_of_kin_name'] ?? '');
    $next_of_kin_phone = sanitize($_POST['next_of_kin_phone'] ?? '');
    $next_of_kin_relationship = sanitize($_POST['next_of_kin_relationship'] ?? '');
    $next_of_kin_address = sanitize($_POST['next_of_kin_address'] ?? '');

    if (empty($customer_name)) {
        $errors[] = 'Customer name is required';
    }

    if (!empty($email) && !validateEmail($email)) {
        $errors[] = 'Invalid email format';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE customers SET customer_name = ?, national_id = ?, date_of_birth = ?, gender = ?, phone = ?, email = ?, address = ?, occupation = ?, employer = ?, monthly_income = ?, next_of_kin_name = ?, next_of_kin_phone = ?, next_of_kin_relationship = ?, next_of_kin_address = ? WHERE customer_id = ?");
            $stmt->execute([
                $customer_name,
                $national_id,
                $date_of_birth,
                $gender,
                $phone,
                $email,
                $address,
                $occupation,
                $employer,
                $monthly_income,
                $next_of_kin_name,
                $next_of_kin_phone,
                $next_of_kin_relationship,
                $next_of_kin_address,
                $customer_id
            ]);

            logAudit($user_id, 'Edit Customer', 'customers', $customer_id, null, ['customer_name' => $customer_name]);

            header('Location: customer_account.php?id=' . $customer_id . '&msg=updated');
            exit();
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Prefill form values
$prefill = array_merge($customer, [
    'monthly_income' => $customer['monthly_income'] ?? ''
]);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Customer - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" onerror="this.onerror=null;this.href='../assets/css/fontawesome-all.min.css';">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
</head>
<body class="theme-<?php echo $current_theme; ?>">
    <style>
    /* Ensure main content is not hidden behind sidebar */
    .admin-main {
        margin-left: 260px; /* width of expanded sidebar */
        transition: margin-left 0.4s cubic-bezier(0.25, 1, 0.5, 1);
        min-height: 100vh;
    }
    @media (max-width: 1024px) {
        .admin-main { margin-left: 88px; }
    }
    @media (max-width: 768px) {
        .admin-main { margin-left: 0; }
    }
    </style>
    <div class="admin-container">
        <?php 
        $user_type = 'admin';
        $app_name = APP_NAME;
        $base_path = '../';
        include '../includes/sidebar_template.php'; 
        ?>
        <div class="admin-main">
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-user-edit"></i> Edit Customer</h1>
                    <p>Modify customer details</p>
                </div>
                <a href="customer_account.php?id=<?php echo $customer_id; ?>" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back</a>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $err): ?>
                        <p><?php echo htmlspecialchars($err); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <form method="POST" class="form-container">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Full Name</label>
                                <input type="text" name="customer_name" class="form-control" required value="<?php echo htmlspecialchars($prefill['customer_name'] ?? ''); ?>">
                            </div>

                            <div class="form-group">
                                <label>Date of Birth</label>
                                <input type="date" name="date_of_birth" class="form-control" value="<?php echo htmlspecialchars($prefill['date_of_birth'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Gender</label>
                                <select name="gender" class="form-control">
                                    <option value="">--</option>
                                    <option value="male" <?php echo (isset($prefill['gender']) && $prefill['gender'] === 'male') ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo (isset($prefill['gender']) && $prefill['gender'] === 'female') ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>National ID</label>
                                <input type="text" name="national_id" class="form-control" value="<?php echo htmlspecialchars($prefill['national_id'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Phone</label>
                                <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($prefill['phone'] ?? ''); ?>">
                            </div>

                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($prefill['email'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Address</label>
                            <textarea name="address" class="form-control"><?php echo htmlspecialchars($prefill['address'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Occupation</label>
                                <input type="text" name="occupation" class="form-control" value="<?php echo htmlspecialchars($prefill['occupation'] ?? ''); ?>">
                            </div>

                            <div class="form-group">
                                <label>Employer</label>
                                <input type="text" name="employer" class="form-control" value="<?php echo htmlspecialchars($prefill['employer'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Monthly Income</label>
                            <input type="number" name="monthly_income" class="form-control" step="0.01" value="<?php echo htmlspecialchars($prefill['monthly_income'] ?? ''); ?>">
                        </div>

                        <fieldset class="form-section">
                            <legend class="form-section-title">Next of Kin</legend>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Name</label>
                                    <input type="text" name="next_of_kin_name" class="form-control" value="<?php echo htmlspecialchars($prefill['next_of_kin_name'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label>Phone</label>
                                    <input type="text" name="next_of_kin_phone" class="form-control" value="<?php echo htmlspecialchars($prefill['next_of_kin_phone'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Relationship</label>
                                <select name="next_of_kin_relationship" class="form-control">
                                    <option value="">-- Select Relationship --</option>
                                    <?php $relationship_opts = ['Father','Mother','Sister','Brother','Spouse','Wife','Husband','Son','Daughter','Uncle','Aunt','Cousin','Nephew','Niece','Friend','Guardian','Other']; ?>
                                    <?php foreach ($relationship_opts as $opt): ?>
                                        <option value="<?php echo $opt; ?>" <?php echo (isset($prefill['next_of_kin_relationship']) && $prefill['next_of_kin_relationship']==$opt) ? 'selected' : ''; ?>><?php echo $opt; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Address</label>
                                <textarea name="next_of_kin_address" class="form-control"><?php echo htmlspecialchars($prefill['next_of_kin_address'] ?? ''); ?></textarea>
                            </div>
                        </fieldset>

                        <div style="display:flex; gap:12px; justify-content:flex-end; margin-top:12px;">
                            <a href="customer_account.php?id=<?php echo $customer_id; ?>" class="btn btn-outline">Cancel</a>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
