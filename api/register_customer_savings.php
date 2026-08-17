<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
require_once '../csrf_protection.php';

requireAdminOrOfficer();
header('Content-Type: application/json');

requireValidCSRFToken();

$customer_name = sanitize($_POST['customer_name'] ?? '');
$national_id = sanitize($_POST['national_id'] ?? '');
$date_of_birth = $_POST['date_of_birth'] ?? date('2000-01-01');
$gender = sanitize($_POST['gender'] ?? 'Not specified');
$phone = sanitize($_POST['phone'] ?? '');
$email = sanitize($_POST['email'] ?? null);
$address = sanitize($_POST['address'] ?? '');
$occupation = sanitize($_POST['occupation'] ?? '');
$employer = sanitize($_POST['employer'] ?? '');
$monthly_income = isset($_POST['monthly_income']) && $_POST['monthly_income'] !== '' ? floatval($_POST['monthly_income']) : null;
$initial_savings = isset($_POST['initial_savings']) ? floatval($_POST['initial_savings']) : 0.00;
$payment_mode = sanitize($_POST['payment_mode'] ?? 'cash');
$duration_months = isset($_POST['duration_months']) ? intval($_POST['duration_months']) : 12;

$errors = [];
if (empty($customer_name)) $errors[] = 'Customer name is required';
if (empty($phone)) $errors[] = 'Phone number is required';
if (!empty($email) && !validateEmail($email)) $errors[] = 'Invalid email address';
if (!empty($phone) && !validatePhone($phone)) $errors[] = 'Invalid phone number';

if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode('; ', $errors)]);
    exit;
}

try {
    $pdo->beginTransaction();

    // Check if savings customer already exists
    $stmt_check = $pdo->prepare("SELECT savings_customer_id FROM savings_customers WHERE national_id = ?");
    $stmt_check->execute([$national_id]);
    $existing = $stmt_check->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        $savings_customer_id = $existing['savings_customer_id'];
    } else {
        // Create new savings customer (not linked to loans)
        $system_username = 'savings_' . uniqid();
        $system_password = bin2hex(random_bytes(8));
        $hashed_password = password_hash($system_password, PASSWORD_BCRYPT);

        $stmt_user = $pdo->prepare("
            INSERT INTO users (username, email, phone, password, user_type, is_active)
            VALUES (?, ?, ?, ?, 'customer', 1)
        ");
        $stmt_user->execute([$system_username, $email ?: null, $phone, $hashed_password]);
        $new_user_id = $pdo->lastInsertId();

        // Create savings customer profile
        $stmt_customer = $pdo->prepare("
            INSERT INTO savings_customers (user_id, customer_name, national_id, date_of_birth, gender, address, phone, email, occupation, employer, monthly_income, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ");
        $stmt_customer->execute([$new_user_id, $customer_name, $national_id, $date_of_birth, $gender, $address, $phone, $email ?: null, $occupation, $employer, $monthly_income]);
        $savings_customer_id = $pdo->lastInsertId();
    }

    // Create savings account
    $res = createSavingsAccount($savings_customer_id, $initial_savings, $duration_months, $_SESSION['user_id']);
    if (empty($res['success'])) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $res['message'] ?? 'Failed to create savings account']);
        exit;
    }

    $pdo->commit();

    echo json_encode(['success' => true, 'savings_customer_id' => $savings_customer_id, 'savings_id' => $res['savings_id']]);
    <?php
    // API removed: savings functionality has been removed from this codebase.
    http_response_code(410);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Removed']);
    exit;
}
