<?php
// Savings module removed from this installation.
http_response_code(410);
header('Content-Type: text/plain; charset=utf-8');
echo "This admin resource has been removed from the application.";
exit;

// --- Data Fetching ---
$stats = getSavingsStats();
$accounts = getAllSavingsAccountsWithBalances();

// Get customers *without* an active savings account for new account registration
try {
    $new_customers = $pdo->query("
        SELECT sc.savings_customer_id, sc.customer_name 
        FROM savings_customers sc
        WHERE sc.savings_customer_id NOT IN (SELECT DISTINCT savings_customer_id FROM savings_accounts WHERE status = 'active')
        ORDER BY sc.customer_name
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Admin savings new customers query error: ' . $e->getMessage());
    $new_customers = [];
}

// NOTE: POST handling for 'register_new_customer' and 'create_savings_account' 
// should be placed here or in a dedicated controller file before the HTML output.

// Include Header (Assuming this includes your main layout/sidebar)
include $base_path . 'includes/header.php'; 
?>

<div class="main-content">
    <div class="page-header">
        <h1><i class="fas fa-wallet"></i> Savings Module Dashboard</h1>
        <p>Manage all customer savings accounts, transactions, and balances.</p>
    </div>

    <div class="stats-grid stats-grid-4 stats-row">
        
        <div class="stat-card stat-card-primary stat-card-gold">
            <div class="value"><?= formatMoney($stats['total_balance'] ?? 0); ?></div>
            <div class="label">Total Savings Balance</div>
            <i class="fas fa-chart-line"></i>
        </div>
        
        <div class="stat-card stat-card-secondary stat-card-blue">
            <div class="value"><?= $stats['total_active_accounts'] ?? 0; ?></div>
            <div class="label">Active Accounts</div>
            <i class="fas fa-users"></i>
        </div>
        
        <div class="stat-card stat-card-success">
            <div class="value"><?= formatMoney($stats['total_deposits_all'] ?? 0); ?></div>
            <div class="label">Total Deposits (Initial + Trans.)</div>
            <i class="fas fa-arrow-up"></i>
        </div>
        
        <div class="stat-card stat-card-danger">
            <div class="value"><?= formatMoney($stats['total_withdrawals'] ?? 0); ?></div>
            <div class="label">Total Withdrawals</div>
            <i class="fas fa-arrow-down"></i>
        </div>
    </div>
    
    <div class="section-title">
        <h2>Savings Account Management</h2>
        <button class="btn btn-primary" onclick="openRegistrationModal();"><i class="fas fa-plus"></i> New Savings Account</button>
        <button class="btn btn-secondary"><i class="fas fa-file-excel"></i> Export Report</button>
    </div>

    <div class="card card-table">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Account ID</th>
                        <th>Customer Name</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Duration</th>
                        <th>Current Balance</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($accounts)): ?>
                    <tr>
                        <td colspan="7" class="text-center">No active savings accounts found.</td>
                    </tr>
                    <?php endif; ?>
                    <?php foreach ($accounts as $account): ?>
                    <tr>
                        <td><?= $account['savings_id']; ?></td>
                        <td><?= htmlspecialchars($account['customer_name']); ?></td>
                        <td><?= htmlspecialchars($account['phone']); ?></td>
                        <td><span class="badge badge-<?= $account['status'] == 'active' ? 'success' : 'secondary'; ?>"><?= ucfirst($account['status']); ?></span></td>
                        <td><?= $account['duration_months']; ?> Months</td>
                        <td id="balance-<?= $account['savings_id']; ?>">
                            <strong><?= formatMoney($account['balance']); ?></strong>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-success" title="Record Deposit" onclick="showTransactionModal(<?= $account['savings_id']; ?>, 'deposit', '<?= htmlspecialchars($account['customer_name']); ?>')"><i class="fas fa-plus"></i></button>
                            <!-- Delete/withdrawal button removed -->
                            <button class="btn btn-sm btn-info" title="View Transactions"><i class="fas fa-history"></i></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Registration Modal (copied from officer/savings.php) -->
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
                <input type="text" name="next_of_kin_relationship" id="next_of_kin_relationship" class="form-control" placeholder="e.g., Sister, Brother, Parent">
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

<title>Manage Savings - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<div id="transactionModal" class="modal simple-modal" style="display: none;">
    <div class="modal-content">
        <h4 id="transactionTitle">Record Transaction</h4>
        <p>Customer: <strong id="customerNamePlaceholder"></strong></p>
        <div id="modalAlertTrans"></div>
        
        <form id="transactionForm" method="POST">
            <input type="hidden" name="savings_id" id="modalSavingsId">
            <input type="hidden" name="transaction_type" id="modalTransactionType">
            <input type="number" name="amount" placeholder="Amount (e.g., 5000.00)" required min="1" step="0.01" class="form-control" style="margin-bottom:10px;">
            <select name="payment_mode" required class="form-control" style="margin-bottom:10px;">
                <option value="">Payment Mode</option>
                <option value="cash">Cash</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="mobile_money">Mobile Money</option>
                <option value="cheque">Cheque</option>
            </select>
            <textarea name="notes" placeholder="Transaction Notes (Optional)" class="form-control" style="margin-bottom:10px;"></textarea>
            
            <button type="submit" class="btn btn-primary" style="width:100%;">Record Transaction</button>
            <button type="button" onclick="hideTransactionModal();" class="btn btn-secondary" style="width:100%; margin-top:8px;">Cancel</button>
        </form>
    </div>
</div>

<script>
    // Global function to show transaction modal
    function showTransactionModal(savingsId, type, customerName) {
        document.getElementById('modalSavingsId').value = savingsId;
        document.getElementById('modalTransactionType').value = type;
        document.getElementById('customerNamePlaceholder').innerText = customerName;
        document.getElementById('transactionTitle').innerText = 'Record ' + (type === 'deposit' ? 'Deposit' : 'Withdrawal');
        
        var submitBtn = document.querySelector('#transactionForm button[type="submit"]');
        submitBtn.className = 'btn ' + (type === 'deposit' ? 'btn-success' : 'btn-danger');

        document.getElementById('transactionModal').style.display = 'flex';
    }

    function hideTransactionModal() {
        document.getElementById('transactionModal').style.display = 'none';
        document.getElementById('transactionForm').reset();
        document.getElementById('modalAlertTrans').innerHTML = '';
    }

    // Registration modal open/close (standardized with officer page)
    function openRegistrationModal() {
        document.getElementById('registrationModal').style.display = 'flex';
    }
    function closeRegistrationModal() {
        document.getElementById('registrationModal').style.display = 'none';
        // reset the form inside the modal if present
        var f = document.querySelector('#registrationModal form');
        if (f) f.reset();
        document.getElementById('modalAlert') && (document.getElementById('modalAlert').innerHTML = '');
    }

    document.addEventListener('DOMContentLoaded', function(){
        var rm = document.getElementById('registrationModal');
        if (rm) {
            rm.addEventListener('click', function(e){ if (e.target === this) closeRegistrationModal(); });
        }
    });

    // Handle AJAX Submission for Transaction (Based on your snippet)
    document.addEventListener('DOMContentLoaded', function(){
        document.getElementById('transactionForm').addEventListener('submit', function(e){
            e.preventDefault();
            var form = e.target;
            var data = new FormData(form);
            // Assuming the CSRF token is available globally via window.__CSRF_TOKEN
            if (!data.get('csrf_token')) data.append('csrf_token', window.__CSRF_TOKEN);
            
            // Assuming your transaction API endpoint is active and secured
            fetch('<?= $base_path; ?>api/savings_transaction.php', {
                method: 'POST',
                credentials: 'same-origin',
                body: data
            }).then(function(res){ 
                return res.json(); 
            }).then(function(json){
                var alertEl = document.getElementById('modalAlertTrans');
                if (json.success) {
                    // Update balance in the table and total balance on the dashboard
                    var sid = data.get('savings_id');
                    var balCell = document.querySelector('#balance-' + sid);
                    if (balCell) balCell.innerHTML = '<strong>' + formatMoney(json.balance) + '</strong>';

                    // Simple reload to update dashboard stats, or implement full AJAX update
                    window.location.reload(); 
                    
                    alert('Transaction recorded successfully!');

                    hideTransactionModal();
                } else {
                    alertEl.innerHTML = '<div class="alert alert-danger">' + (json.message || 'An unknown error occurred.') + '</div>';
                }
            }).catch(function(err){
                document.getElementById('modalAlertTrans').innerHTML = '<div class="alert alert-danger">Network error.</div>';
            });
        });
    });

    // Helper to format money (You should define formatMoney() in your global JS or PHP)
    function formatMoney(amount) {
        if (typeof Intl !== 'undefined' && Intl.NumberFormat) {
            return 'USD ' + new Intl.NumberFormat('en-US', { minimumFractionDigits: 2 }).format(amount);
        }
        return amount;
    }
</script>

<?php
include $base_path . 'includes/footer.php';
// NOTE: Ensure your header and footer files exist and include all necessary dependencies (CSS, JS)
// The modal styles are assumed to be present in your style.css or a dedicated modal.css.
?>