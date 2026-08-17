<?php
// admin/manage_access_ui.php
// Modal content for managing a loan: View and Edit options

$loan_id = isset($_GET['loan_id']) ? intval($_GET['loan_id']) : 0;
if (!$loan_id) {
    echo '<div class="alert alert-danger">Invalid loan ID.</div>';
    exit;
}

// Fetch customer_id for this loan
$customer_id = 0;
require_once '../config.php';
require_once '../functions.php';
$stmt = $pdo->prepare('SELECT customer_id FROM loans WHERE loan_id = ?');
$stmt->execute([$loan_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if ($row) {
    $customer_id = $row['customer_id'];
}
?>
<style>
    /* Make the modal content slightly transparent */
    #manageModal .modal-content {
        background: rgba(255,255,255,0.92) !important;
        box-shadow: 0 0 32px 0 rgba(10,35,66,0.12);
        border-radius: 16px;
    }
    #manageModal .modal-header, #manageModal .modal-body {
        background: transparent !important;
    }
    /* Button color tweaks for clarity */
    #manageModal .btn-primary {
        background: #0a2342;
        border: none;
    }
    #manageModal .btn-info {
        background: #00cfff;
        color: #0a2342;
        border: none;
    }
</style>
<div class="text-center">
    <h5>Manage Loan #<?php echo $loan_id; ?></h5>
    <div class="d-flex flex-column align-items-center mt-3" style="gap: 1rem;">
        <a href="grant_officer_loan_access.php?loan_id=<?php echo $loan_id; ?>" class="btn btn-warning w-100 mb-2">
            <i class="fas fa-user-shield"></i> Manage Access
        </a>
        <a href="customer_account.php?id=<?php echo $customer_id; ?>" class="btn btn-primary w-100 mb-2">
            <i class="fas fa-eye"></i> View
        </a>
        <!-- Edit button removed as per request -->
    </div>
</div>
<!-- No JS needed: links go directly to the correct pages -->
