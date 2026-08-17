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

// handle optional POST redirect from internal form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // forward to API - user will need to include CSRF token
    // But for convenience, handle simple create here
    $type = $_POST['transaction_type'] ?? '';
    $amount = floatval($_POST['amount'] ?? 0);
    $notes = sanitize($_POST['notes'] ?? '');
    if (in_array($type, ['deposit','withdrawal']) && $amount > 0) {
        $res = recordSavingsTransaction($id, $type, $amount, date('Y-m-d H:i:s'), $_SESSION['user_id'], $notes);
        if ($res['success']) {
            header('Location: savings_view.php?id=' . $id);
            exit;
        } else {
            $error = $res['message'] ?? 'Failed';
        }
    }
}

$transactions = $pdo->prepare("SELECT * FROM savings_transactions WHERE savings_id = ? ORDER BY transaction_date DESC LIMIT 500");
$transactions->execute([$id]);
$txs = $transactions->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
include '../includes/sidebar_template.php';
?>
<div class="admin-main">
    <div class="page-header">
        <h1>Transactions for Savings #<?php echo $id; ?></h1>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <table class="table">
                <thead><tr><th>ID</th><th>Type</th><th>Amount</th><th>Date</th><th>By</th><th>Notes</th></tr></thead>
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
</div>

<?php include '../includes/footer.php'; ?>
