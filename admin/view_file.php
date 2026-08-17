<?php
// admin/view_file.php
// Minimal loan view for modal

$type = $_GET['type'] ?? '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($type !== 'loan' || !$id) {
    echo '<div class="alert alert-danger">Invalid request.</div>';
    exit;
}

require_once '../config.php';
require_once '../functions.php';
$stmt = $pdo->prepare('SELECT l.*, c.name AS customer_name, c.phone FROM loans l LEFT JOIN customers c ON l.customer_id = c.customer_id WHERE l.loan_id = ?');
$stmt->execute([$id]);
$loan = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$loan) {
    echo '<div class="alert alert-danger">Loan not found.</div>';
    exit;
}
?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title"><i class="fas fa-eye"></i> Loan #<?php echo $loan['loan_id']; ?> Details</h2>
    </div>
    <div class="card-body">
        <p><strong>Customer:</strong> <?php echo htmlspecialchars($loan['customer_name']); ?> (<?php echo htmlspecialchars($loan['phone']); ?>)</p>
        <p><strong>Amount:</strong> <?php echo formatCurrency($loan['loan_amount']); ?></p>
        <p><strong>Interest Rate:</strong> <?php echo formatInterestRate($loan['interest_rate']); ?>%</p>
        <p><strong>Status:</strong> <?php echo ucfirst($loan['status']); ?></p>
        <p><strong>Application Date:</strong> <?php echo formatDate($loan['application_date']); ?></p>
        <!-- Add more fields as needed -->
        <button type="button" class="btn btn-outline" data-bs-dismiss="modal">Close</button>
    </div>
</div>
