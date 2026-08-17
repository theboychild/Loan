<?php
session_start();
require_once 'config.php';
require_once 'functions.php';
requireAdmin();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // First, check/create test customer if needed
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM customers");
        $result = $stmt->fetch();
        
        if ($result['count'] == 0) {
            // No customers, create one
            $stmt = $pdo->prepare("
                INSERT INTO customers (customer_name, phone, email, address, gender, date_of_birth, occupation, monthly_income)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                'Test Customer',
                '0700000001',
                'test@example.com',
                'Test Address',
                'male',
                '1990-01-01',
                'Business',
                1000000
            ]);
            $customer_id = $pdo->lastInsertId();
            $success_msg = "Created test customer (ID: $customer_id)<br>";
        } else {
            // Use existing customer
            $stmt = $pdo->query("SELECT customer_id FROM customers LIMIT 1");
            $cust = $stmt->fetch();
            $customer_id = $cust['customer_id'];
            $success_msg = "Using existing customer (ID: $customer_id)<br>";
        }
        
        // Create test loans with different statuses
        $statuses = ['pending', 'approved', 'disbursed', 'active'];
        $created_count = 0;
        
        foreach ($statuses as $status) {
            // Check if loan with this status already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM loans WHERE customer_id = ? AND status = ?");
            $stmt->execute([$customer_id, $status]);
            $result = $stmt->fetch();
            
            if ($result['count'] == 0) {
                $stmt = $pdo->prepare("
                    INSERT INTO loans (customer_id, officer_id, loan_amount, interest_rate, loan_term_months, purpose, application_date, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $customer_id,
                    1, // Admin user
                    1000000 + ($created_count * 100000),
                    10,
                    12,
                    'Test Loan - ' . $status,
                    date('Y-m-d'),
                    $status
                ]);
                $created_count++;
            }
        }
        
        $success = true;
        $success_msg = ($success_msg ?? "") . "Created $created_count test loans<br>";
        
    } catch (PDOException $e) {
        $errors[] = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Create Test Data - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        .alert { padding: 15px; margin: 20px 0; border-radius: 4px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-danger { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Create Test Data for Payments Dropdown</h1>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <strong>Success!</strong><br>
                <?php echo $success_msg; ?>
                <br><a href="../admin/payments.php">Go to Payments Page</a>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <strong>Error!</strong><br>
                <?php foreach ($errors as $error): ?>
                    <?php echo htmlspecialchars($error); ?><br>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <p>This will create test customers and loans in the database so you can see the payments dropdown working.</p>
        
        <form method="POST">
            <button type="submit">Create Test Data</button>
        </form>
        
        <hr>
        
        <h3>Current Data:</h3>
        <?php
        try {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM customers");
            $result = $stmt->fetch();
            echo "Customers: " . $result['count'] . "<br>";
            
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM loans");
            $result = $stmt->fetch();
            echo "Loans: " . $result['count'] . "<br>";
        } catch (Exception $e) {
            echo "Error reading data: " . $e->getMessage();
        }
        ?>
    </div>
</body>
</html>
