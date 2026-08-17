<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once '../config.php';
require_once '../functions.php';
requireOfficer();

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
$stmt = $pdo->prepare("SELECT c.*, u.email as user_email, u.is_active FROM customers c LEFT JOIN users u ON c.user_id = u.user_id WHERE c.officer_id = ? ORDER BY c.created_at DESC");
$stmt->execute([$user_id]);
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Search functionality
if (isset($_GET['search'])) {
    $search_term = '%' . sanitize($_GET['search']) . '%';
    $stmt = $pdo->prepare("
        SELECT c.*, u.email as user_email, u.is_active 
        FROM customers c 
        LEFT JOIN users u ON c.user_id = u.user_id 
        WHERE c.customer_name LIKE ? OR c.phone LIKE ? OR c.national_id LIKE ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$search_term, $search_term, $search_term]);
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
    <?php include '../includes/theme_support.php'; ?>
</head>
<body class="theme-<?php echo $current_theme; ?>">
    <div class="officer-container">
        <?php 
        $user_type = 'officer';
        $app_name = APP_NAME;
        $app_version = APP_VERSION;
        $base_path = '../';
        include '../includes/sidebar_template.php'; 
        ?>
        
        <div class="officer-main">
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
            
            <div class="search-section">
                <form method="GET" class="search-form">
                        <input type="text" name="search" class="form-control" placeholder="Search by name, phone, or National ID..." value="<?php echo htmlspecialchars($search); ?>" style="flex: 1; min-width: 220px;">
                        <button type="submit" class="btn btn-primary" style="margin-top: 0;">Search</button>
                    </form>
                    <div class="search-actions">
                        <?php if (isset($_GET['search'])): ?>
                        <a href="customers.php" class="btn btn-outline">
                            <i class="fas fa-times"></i> Clear
                        </a>
                        <?php endif; ?>
                </form>
            </div>
            <br>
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
                                
                                <!-- Right Column: ID, DOB, Occupation, Income, Actions -->
                                <div style="display: flex; flex-direction: column; gap: var(--spacing-md);">
                                    <!-- Info Section -->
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
                                    
                                    <!-- Action Buttons moved to full-width footer row -->
                                </div>
                                <div style="grid-column: 1 / -1; display: flex; gap: var(--spacing-xs); justify-content: space-between; flex-wrap: nowrap; margin-top: var(--spacing-md);">
                                    <a href="customer_account.php?id=<?php echo $customer['customer_id']; ?>" class="btn btn-primary btn-card" style="flex: 1;">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <a href="loans.php?action=add&customer_id=<?php echo $customer['customer_id']; ?>" class="btn btn-outline btn-card" style="flex: 1;">
                                        <i class="fas fa-file-invoice-dollar"></i> Loan
                                    </a>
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
        // Ensure toggle functions are available
        document.addEventListener('DOMContentLoaded', function() {
            // Verify sidebar toggle is available
            if (typeof toggleSidebar === 'undefined') {
                console.error('toggleSidebar function not found');
            }
            
            // Verify theme toggle is available
            if (typeof toggleTheme === 'undefined') {
                console.error('toggleTheme function not found');
            }
            
            // Force re-initialization if needed
            const container = document.querySelector('.officer-container');
            if (container) {
                const isCollapsed = localStorage.getItem('officerSidebarCollapsed') === 'true';
                if (isCollapsed) {
                    container.classList.add('sidebar-collapsed');
                }
            }
        });
    </script>
</body>
</html>