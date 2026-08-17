<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdmin();

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: savings.php');
    exit;
}

$s = $pdo->prepare("SELECT s.*, sc.customer_name FROM savings_accounts s LEFT JOIN savings_customers sc ON s.savings_customer_id = sc.savings_customer_id WHERE s.savings_id = ? LIMIT 1");
$s->execute([$id]);
$acc = $s->fetch(PDO::FETCH_ASSOC);
if (!$acc) {
    header('Location: savings.php');
    exit;
}

$balance = getSavingsBalance($id);
$transactions = $pdo->prepare("SELECT * FROM savings_transactions WHERE savings_id = ? ORDER BY transaction_date DESC LIMIT 200");
$transactions->execute([$id]);
$txs = $transactions->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
include '../includes/sidebar_template.php';
?>
<div class="admin-main">
    <div class="page-header">
        <h1>Savings Account #<?php echo $acc['savings_id']; ?></h1>
        <p>Customer: <?php echo htmlspecialchars($acc['customer_name']); ?></p>
    </div>

    <div class="card">
        <div class="card-body">
            <p><strong>Initial Deposit:</strong> <?php echo formatCurrency($acc['initial_deposit']); ?></p>
            <p><strong>Balance:</strong> <?php echo formatCurrency($balance); ?></p>
            <p><strong>Status:</strong> <?php echo htmlspecialchars($acc['status']); ?></p>
            <p><strong>Created At:</strong> <?php echo htmlspecialchars($acc['created_at']); ?></p>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Recent Transactions</h2></div>
        <div class="card-body">
            <table class="table">
                <thead>
                    <tr><th>ID</th><th>Type</th><th>Amount</th><th>Date</th><th>By</th><th>Notes</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($txs as $t): ?>
                        <tr>
                            <td>#<?php echo $t['transaction_id']; ?></td>
                            <td><?php echo htmlspecialchars($t['transaction_type']); ?></td>
                            <td><?php echo formatCurrency($t['amount']); ?></td>
                            <td><?php echo htmlspecialchars($t['transaction_date']); ?></td>
                            <td><?php echo htmlspecialchars(getUserById($t['performed_by'])['username'] ?? 'System'); ?></td>
                            <td><?php echo htmlspecialchars($t['notes']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>New Transaction</h2></div>
        <div class="card-body">
            <form method="POST" action="../api/savings_transaction.php">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="savings_id" value="<?php echo $acc['savings_id']; ?>">
                <div class="form-group">
                    <label>Type</label>
                    <select name="transaction_type" class="form-control">
                        <option value="deposit">Deposit</option>
                        <option value="withdrawal">Withdrawal</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount (UGX)</label>
                    <input type="number" name="amount" class="form-control" step="0.01" min="0.01" required>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <input type="text" name="notes" class="form-control">
                </div>
                <div class="form-group">
                    <label>&nbsp;</label>
                    <button class="btn btn-primary">Submit</button>
                </div>
            </form>
        </div>
    </div>

</div>

<?php include '../includes/footer.php'; ?>
