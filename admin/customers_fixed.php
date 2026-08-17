<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdminOrOfficer();

$is_admin = isAdmin();
$user_id = $_SESSION['user_id'];

// Check for success message from add customer redirect
$customer_added = false;
$customer_added_name = '';
$loan_added = false;
$customer_warning = null;
if (isset($_SESSION['customer_added'])) {
    $customer_added = true;
    $customer_added_name = $_SESSION['customer_added_name'] ?? '';
    $loan_added = isset($_SESSION['loan_added']);
    $customer_warning = $_SESSION['customer_warning'] ?? null;
    unset($_SESSION['customer_added'], $_SESSION['customer_added_name'], $_SESSION['loan_added'], $_SESSION['customer_warning']);
}

// Get all customers
$customers = getAllCustomers();

// Search functionality
if (isset($_GET['search']) && $_GET['search'] !== '') {
    $search_term = '%' . sanitize($_GET['search']) . '%';
    $stmt = $pdo->prepare("\n        SELECT c.*, u.email as user_email, u.is_active \n        FROM customers c \n        LEFT JOIN users u ON c.user_id = u.user_id \n        WHERE c.customer_name LIKE ? OR c.phone LIKE ? OR c.national_id LIKE ?\n        ORDER BY c.created_at DESC\n    ");
    $stmt->execute([$search_term, $search_term, $search_term]);
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Management - <?php echo APP_NAME; ?></title>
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
                    <h1><i class="fas fa-users"></i> Manage Customers</h1>
                    <p>View and manage all registered customers</p>
                </div>
                <a href="add_customer.php" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Add New Customer
                </a>
            </div>
            
            <?php if ($customer_added): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <div>
                        <p><strong>Customer "<?php echo htmlspecialchars($customer_added_name); ?>" added successfully!</strong></p>
                        <?php if ($loan_added): ?>
                            <p><strong>Loan application created successfully!</strong></p>
                        <?php elseif ($customer_warning): ?>
                            <p style="color: var(--warning-yellow);"><strong>Note:</strong> Customer created but loan application had issues: <?php echo htmlspecialchars($customer_warning); ?>. You can create a loan manually.</p>
                        <?php else: ?>
                            <p>You can now create a loan application for this customer.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['deleted'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <p>Customer deleted successfully.</p>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['approved'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <p>Customer approved successfully! They can now proceed with transactions.</p>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['rejected'])): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-ban"></i>
                    <p>Customer flagged as rejected. They are now blocked from creating new loans.</p>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['restored'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-undo"></i>
                    <p>Customer restored successfully! They can now proceed with transactions again.</p>
                </div>
            <?php endif; ?>
            
            <div class="search-section">
                <form method="GET" class="search-form">
                    <div class="form-group">
                        <label for="search">Search Customers</label>
                        <input type="text" name="search" id="search" class="form-control" 
                               placeholder="Search by name, phone, or National ID..." 
                               value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                    <?php if (isset($_GET['search'])): ?>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <a href="customers.php" class="btn btn-outline">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">All Customers (<?php echo count($customers); ?>)</h2>
                </div>
                
                <?php if (empty($customers)): ?>
                    <div class="empty-state">
                        <i class="fas fa-users-slash"></i>
                        <h3>No Customers Found</h3>
                        <p>Start by adding your first customer.</p>
                        <a href="add_customer.php" class="btn btn-primary" style="margin-top: var(--spacing-lg);">
                            <i class="fas fa-user-plus"></i> Add Customer
                        </a>
                    </div>
                <?php else: ?>
                    <div class="card-body" style="padding: var(--spacing-lg);">
                    <div class="customers-grid">
                        <?php foreach ($customers as $customer): 
                            $age = 0;
                            if ($customer['date_of_birth']) {
                                $birth_date = new DateTime($customer['date_of_birth']);
                                $today = new DateTime();
                                $age = $today->diff($birth_date)->y;
                            }
                            
                            $customer_loans = [];
                            try {
                                $loan_stmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(loan_amount) as total_amount, SUM(total_paid) as total_paid FROM loans WHERE customer_id = ?");
                                $loan_stmt->execute([$customer['customer_id']]);
                                $customer_loans = $loan_stmt->fetch(PDO::FETCH_ASSOC);
                            } catch (PDOException $e) {}
                        ?>
                            <div class="customer-card-modern" style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--spacing-lg); padding: var(--spacing-lg); align-items: start;">
                                <!-- Left Column: Name, Age, Phone, Email -->
                                <div style="display: flex; flex-direction: column; gap: var(--spacing-md);">
                                    <div>
                                        <h3 style="margin: 0 0 var(--spacing-xs) 0; font-size: var(--font-size-xl); font-weight: 700; color: var(--dark-blue);">
                                            <?php echo htmlspecialchars($customer['customer_name']); ?>
                                        </h3>
                                        <p style="margin: var(--spacing-xs) 0 0 0; font-size: var(--font-size-base); color: var(--medium-gray);">
                                            <?php echo $age; ?> years
                                        </p>
                                    </div>
                                    
                                    <div style="display: flex; flex-direction: column; gap: var(--spacing-sm);">
                                        <p style="margin: 0; font-size: var(--font-size-sm); color: var(--medium-gray);">
                                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($customer['phone']); ?>
                                        </p>
                                        <?php if ($customer['email']): ?>
                                        <p style="margin: 0; font-size: var(--font-size-sm); color: var(--medium-gray);">
                                            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($customer['email']); ?>
                                        </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Right Column: ID, DOB, Occupation, Income -->
                                <div style="display: flex; flex-direction: column; gap: var(--spacing-md);">
                                    <div style="display: flex; flex-direction: column; gap: var(--spacing-sm);">
                                        <?php if ($customer['national_id']): ?>
                                        <div style="font-size: var(--font-size-sm);">
                                            <i class="fas fa-id-card"></i> <strong>ID:</strong> <?php echo htmlspecialchars($customer['national_id']); ?>
                                        </div>
                                        <?php endif; ?>

                                        <?php if ($customer['date_of_birth']): ?>
                                        <div style="font-size: var(--font-size-sm);">
                                            <i class="fas fa-birthday-cake"></i> <strong>DOB:</strong> <?php echo formatDate($customer['date_of_birth']); ?>
                                        </div>
                                        <?php endif; ?>

                                        <?php if ($customer['occupation']): ?>
                                        <div style="font-size: var(--font-size-sm);">
                                            <i class="fas fa-briefcase"></i> <strong>Occupation:</strong> <?php echo htmlspecialchars($customer['occupation']); ?>
                                        </div>
                                        <?php endif; ?>

                                        <?php if ($customer['monthly_income']): ?>
                                        <div style="font-size: var(--font-size-sm);">
                                            <i class="fas fa-money-bill-wave"></i> <strong>Monthly Income:</strong> <?php echo formatCurrency($customer['monthly_income']); ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Action Buttons moved to full-width footer row -->
                                <div style="grid-column: 1 / -1; display: flex; gap: var(--spacing-sm); justify-content: flex-start; flex-wrap: wrap; margin-top: var(--spacing-md);">
                                    <a href="customer_account.php?id=<?php echo $customer['customer_id']; ?>" class="btn btn-primary btn-card">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="edit_customer.php?id=<?php echo $customer['customer_id']; ?>" class="btn btn-outline btn-card">
                                        <i class="fas fa-user-edit"></i> Edit
                                    </a>
                                    <a href="loans.php?action=add&customer_id=<?php echo $customer['customer_id']; ?>" class="btn btn-outline btn-card" <?php echo (!empty($customer['is_flagged']) ? 'disabled style="opacity:0.5;pointer-events:none;"' : ''); ?>>
                                        <i class="fas fa-file-invoice-dollar"></i> Loan
                                    </a>
                                    <?php if ($is_admin): ?>
                                        <?php
                                            $show_actions = true;
                                            if (isset($customer['status'])) {
                                                $show_actions = ($customer['status'] === 'pending');
                                            } elseif (array_key_exists('is_flagged', $customer)) {
                                                $show_actions = ($customer['is_flagged'] === null || $customer['is_flagged'] === '');
                                            }
                                        ?>
                                        <?php if (!$show_actions && isset($customer['is_flagged']) && $customer['is_flagged']): ?>
                                            <a href="customers.php?restore=<?php echo $customer['customer_id']; ?>" class="btn btn-success btn-card" onclick="return confirm('Restore this flagged customer?');">
                                                <i class="fas fa-undo"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($show_actions): ?>
                                            <a href="customers.php?reject=<?php echo $customer['customer_id']; ?>" class="btn btn-warning btn-card" onclick="return confirm('Flag this customer as rejected? Transactions will be blocked.');">
                                                <i class="fas fa-ban"></i>
                                            </a>
                                            <a href="customers.php?approve=<?php echo $customer['customer_id']; ?>" class="btn btn-success btn-card" onclick="return confirm('Approve this customer?');">
                                                <i class="fas fa-check"></i>
                                            </a>
                                        <?php endif; ?>
                                        // ...existing code...
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Sidebar toggle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            if (isCollapsed) {
                document.querySelector('.admin-container').classList.add('sidebar-collapsed');
            }
            window.addEventListener('storage', function(e){
                if (e.key === 'sidebarCollapsed') {
                    var collapsed = e.newValue === 'true';
                    var container = document.querySelector('.admin-container');
                    if (!container) return;
                    if (collapsed) container.classList.add('sidebar-collapsed'); else container.classList.remove('sidebar-collapsed');
                }
            });
        });
    </script>
</body>
</html>
