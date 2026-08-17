<?php
// Savings module removed from this installation.
http_response_code(410);
header('Content-Type: text/plain; charset=utf-8');
echo "This resource has been removed from the application.";
exit;

// Get savings customers without savings accounts (available for registration)
try {
    $customers = $pdo->query("
        SELECT sc.savings_customer_id, sc.customer_name, sc.phone, sc.email
        FROM savings_customers sc
        WHERE sc.savings_customer_id NOT IN (SELECT DISTINCT savings_customer_id FROM savings_accounts)
        ORDER BY sc.customer_name
        LIMIT 500
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Officer savings customers query error: ' . $e->getMessage());
    $customers = [];
} // Fixed syntax

// Handle new customer registration with savings account
$errors = [];
$success = false;
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_new_customer'])) {
    $customer_name = sanitize($_POST['customer_name'] ?? '');
    $national_id = sanitize($_POST['national_id'] ?? '');
    $residence = sanitize($_POST['residence'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $initial_savings = floatval($_POST['initial_savings'] ?? 0);
    $payment_mode = sanitize($_POST['payment_mode'] ?? '');
    $next_of_kin_name = sanitize($_POST['next_of_kin_name'] ?? '');
    $next_of_kin_relationship = sanitize($_POST['next_of_kin_relationship'] ?? '');
    $next_of_kin_phone = sanitize($_POST['next_of_kin_phone'] ?? '');
    $next_of_kin_address = sanitize($_POST['next_of_kin_address'] ?? '');

    // Validate required fields
    if (empty($customer_name)) $errors[] = 'Customer name is required';
    if (empty($national_id)) $errors[] = 'National ID is required';
    if (empty($residence)) $errors[] = 'Residence is required';
    if (empty($phone)) $errors[] = 'Phone number is required';
    if ($initial_savings < 0) $errors[] = 'Initial savings cannot be negative';
    if (empty($payment_mode)) $errors[] = 'Payment mode is required';

    // Validate phone
    if (!empty($phone) && !validatePhone($phone)) {
        $errors[] = 'Invalid phone number';
    }

    // Validate email if provided
    if (!empty($email) && !validateEmail($email)) {
        $errors[] = 'Invalid email address';
    }
}
// set theme and output page header
$current_theme = $_SESSION['theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Savings Accounts - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <?php include '../includes/theme_support.php'; ?>
</head>
<body class="theme-<?php echo $current_theme; ?>">
    <div class="admin-container">
        <?php 
        $user_type = 'officer';
        $app_name = APP_NAME;
        $app_version = APP_VERSION;
        $base_path = '../';
        include '../includes/sidebar_template.php'; 
        ?>
        <div class="admin-main">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-piggy-bank"></i> Savings Accounts</h1>
            <p>Manage customer savings accounts and track deposits/withdrawals</p>
        </div>
        <div>
            <button class="btn btn-primary" onclick="openRegistrationModal();"><i class="fas fa-user-plus"></i> Register New Customer</button>
        <script>
        function openRegistrationModal() {
            document.getElementById('registrationModal').style.display = 'flex';
        }
        function closeRegistrationModal() {
            document.getElementById('registrationModal').style.display = 'none';
        }
        document.addEventListener('DOMContentLoaded', function(){
            document.getElementById('registrationModal').addEventListener('click', function(e){
                if (e.target === this) closeRegistrationModal();
            });
        });
        </script>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <p><?php echo htmlspecialchars($success_message ?? 'Savings account created.'); ?></p></div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <div><?php foreach ($errors as $err): ?><p><?php echo htmlspecialchars($err); ?></p><?php endforeach; ?></div></div>
    <?php endif; ?>
    
    <!-- Quick Summary Stats -->
    <?php
        $total_accounts = count($savings_list);
        $total_balance = 0;
        foreach ($savings_list as $ss) {
            $total_balance += floatval(getSavingsBalance($ss['savings_id']));
        }
    ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-chart-pie"></i> Overview</h2>
        </div>
        <div class="card-body">
            <div class="stats-row stats-grid-3col">
                <div class="stat-mini-card">
                    <div class="mini-icon"><i class="fas fa-piggy-bank"></i></div>
                    <h4>Total Accounts</h4>
                    <div class="value"><?php echo intval($total_accounts); ?></div>
                    <div class="muted">Active savings accounts</div>
                </div>
                <div class="stat-mini-card">
                    <div class="mini-icon"><i class="fas fa-money-bill-wave"></i></div>
                    <h4>Total Balance</h4>
                    <div class="value"><?php echo formatCurrency($total_balance); ?></div>
                    <div class="muted">Combined balances</div>
                </div>
                <div class="stat-mini-card">
                    <div class="mini-icon"><i class="fas fa-users"></i></div>
                    <h4>Active Customers</h4>
                    <div class="value"><?php echo count(array_unique(array_column($savings_list, 'customer_id'))); ?></div>
                    <div class="muted">Unique customers</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2><i class="fas fa-users"></i> Available Customers</h2></div>
        <div class="card-body">
            <?php if (empty($customers)): ?>
                <div style="text-align:center; padding:40px; color:#666;">
                    <i class="fas fa-inbox" style="font-size:48px; margin-bottom:10px; display:block; opacity:0.5;"></i>
                    <p>No customers available yet.</p>
                </div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $c): ?>
                            <tr>
                                <td><strong>#<?php echo $c['savings_customer_id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($c['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($c['phone'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($c['email'] ?? '-'); ?></td>
                                <td><a href="customer_account.php?id=<?php echo $c['savings_customer_id']; ?>" class="btn btn-sm" title="View customer"><i class="fas fa-eye"></i></a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Registration Modal - New Customer Only -->
    <div id="registrationModal" class="modal" style="display:none; position:fixed; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5); align-items:center; justify-content:center; z-index:2000;">
        <div class="modal-content" style="background:#fff; padding:30px; border-radius:8px; width:600px; max-width:95%; max-height:90vh; overflow-y:auto;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h3><i class="fas fa-user-plus"></i> Register New Savings Customer</h3>
                <button type="button" onclick="closeRegistrationModal()" style="background:none; border:none; font-size:24px; cursor:pointer;">&times;</button>
            </div>

            <!-- New Customer Form -->
            <form method="POST" class="form-row">
                <input type="hidden" name="register_new_customer" value="1">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="form-group">
                    <label for="customer_name">Full Name *</label>
                    <input type="text" name="customer_name" id="customer_name" class="form-control" placeholder="e.g., John Doe" required>
                </div>
                
                <div class="form-group">
                    <label for="national_id">National ID *</label>
                    <input type="text" name="national_id" id="national_id" class="form-control" placeholder="e.g., CM234567890ABC" required>
                </div>
                
                <div class="form-group">
                    <label for="residence">Residence/Address *</label>
                    <input type="text" name="residence" id="residence" class="form-control" placeholder="e.g., Kampala, Uganda" required>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="tel" name="phone" id="phone" class="form-control" placeholder="e.g., +256701234567" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="e.g., john@example.com">
                </div>
                
                <div class="form-group">
                    <label for="initial_savings">Initial Savings Amount (UGX) *</label>
                    <input type="number" name="initial_savings" id="initial_savings" class="form-control" step="0.01" min="0" value="0.00" placeholder="Amount to save" required>
                </div>
                
                <div class="form-group">
                    <label for="payment_mode">Payment Mode *</label>
                    <select name="payment_mode" id="payment_mode" class="form-control" required>
                        <option value="">Select Payment Mode</option>
                        <option value="cash">Cash</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="mobile_money">Mobile Money</option>
                        <option value="cheque">Cheque</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                
                <hr style="margin:16px 0;">
                <h5 style="margin-bottom:12px;">Next of Kin (Optional)</h5>
                
                <div class="form-group">
                    <label for="next_of_kin_name">Next of Kin Name</label>
                    <input type="text" name="next_of_kin_name" id="next_of_kin_name" class="form-control" placeholder="e.g., Jane Doe">
                </div>
                
                <div class="form-group">
                    <label for="next_of_kin_relationship">Relationship</label>
                    <select name="next_of_kin_relationship" id="next_of_kin_relationship" class="form-control" required>
                        <option value="">-- Select Relationship --</option>
                        <option value="Father">Father</option>
                        <option value="Mother">Mother</option>
                        <option value="Sister">Sister</option>
                        <option value="Brother">Brother</option>
                        <option value="Spouse">Spouse</option>
                        <option value="Wife">Wife</option>
                        <option value="Husband">Husband</option>
                        <option value="Son">Son</option>
                        <option value="Daughter">Daughter</option>
                        <option value="Uncle">Uncle</option>
                        <option value="Aunt">Aunt</option>
                        <option value="Cousin">Cousin</option>
                        <option value="Nephew">Nephew</option>
                        <option value="Niece">Niece</option>
                        <option value="Friend">Friend</option>
                        <option value="Guardian">Guardian</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="next_of_kin_phone">Phone Number</label>
                    <input type="tel" name="next_of_kin_phone" id="next_of_kin_phone" class="form-control" placeholder="e.g., +256701234567">
                </div>
                
                <div class="form-group">
                    <label for="next_of_kin_address">Address</label>
                    <input type="text" name="next_of_kin_address" id="next_of_kin_address" class="form-control" placeholder="e.g., Kampala, Uganda">
                </div>
                
                <div style="display:flex; gap:8px; justify-content:flex-end; margin-top:20px;">
                    <button type="button" onclick="closeRegistrationModal()" class="btn">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-user-plus"></i> Register & Create Account</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openRegistrationModal() {
        document.getElementById('registrationModal').style.display = 'flex';
    }
    
    function closeRegistrationModal() {
        document.getElementById('registrationModal').style.display = 'none';
    }
    
    document.addEventListener('DOMContentLoaded', function(){
        // Close modal when clicking outside
        document.getElementById('registrationModal').addEventListener('click', function(e){
            if (e.target === this) closeRegistrationModal();
        });
    });
    </script>

    <div class="card">
        <div class="card-header"><h2><i class="fas fa-piggy-bank"></i> Active Savings Accounts</h2></div>
        <div class="card-body">
            <?php if (empty($savings_list)): ?>
                <div style="text-align:center; padding:40px; color:#666;">

                    <i class="fas fa-inbox" style="font-size:48px; margin-bottom:10px; display:block; opacity:0.5;"></i>
                    <p>No savings accounts yet. Click "Register New Customer" or "Add to Existing Customer" above to create accounts.</p>
                </div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Initial Deposit</th>
                            <th>Current Balance</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($savings_list as $s): ?>
                            <tr>
                                <td><strong>#<?php echo $s['savings_id']; ?></strong></td>
                                <td><?php echo htmlspecialchars($s['customer_name'] ?? 'N/A'); ?></td>
                                <td><?php echo formatCurrency($s['initial_deposit']); ?></td>
                                <td id="balance-<?php echo $s['savings_id']; ?>"><strong><?php echo formatCurrency(getSavingsBalance($s['savings_id'])); ?></strong></td>
                                <td><span style="background:<?php echo $s['status'] === 'active' ? '#d4edda' : '#f8d7da'; ?>; padding:4px 8px; border-radius:4px; font-size:12px;"><?php echo htmlspecialchars($s['status']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($s['created_at'])); ?></td>
                                <td>
                                    <a href="savings_view.php?id=<?php echo $s['savings_id']; ?>" class="btn btn-sm" title="View details"><i class="fas fa-eye"></i></a>
                                    <a href="savings_transactions.php?id=<?php echo $s['savings_id']; ?>" class="btn btn-sm" title="View transactions"><i class="fas fa-history"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>


<?php include '../includes/footer.php'; ?>

</body>
</html>
