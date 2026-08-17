<?php
// admin/revoke_officer_access.php
require_once '../config.php';
require_once '../functions.php';
session_start();
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $officer_id = intval($_POST['officer_id'] ?? 0);
    $loan_id = intval($_POST['loan_id'] ?? 0);
    $errors = [];
    $success = false;

    if (!$officer_id || !$loan_id) {
        $errors[] = 'Officer and Loan must be selected.';
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM officer_loan_access WHERE officer_id = ? AND loan_id = ?");
            $stmt->execute([$officer_id, $loan_id]);
            $success = true;
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

header('Location: grant_officer_loan_access.php?loan_id=' . urlencode($_POST['loan_id'] ?? ''));
exit();
