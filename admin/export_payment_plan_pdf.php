<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdminOrOfficer();

$loan_id = isset($_GET['loan_id']) ? intval($_GET['loan_id']) : 0;
if (!$loan_id) {
    die('Invalid loan ID.');
}

$fpdf_path = __DIR__ . '/../includes/fpdf/fpdf.php';
if (!file_exists($fpdf_path)) {
    die('Error: FPDF library not found');
}
require_once($fpdf_path);

// Fetch loan details
$stmt = $pdo->prepare("SELECT l.*, c.customer_name, c.national_id FROM loans l JOIN customers c ON l.customer_id = c.customer_id WHERE l.loan_id = ?");
$stmt->execute([$loan_id]);
$loan = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$loan) {
    die('Loan not found.');
}

// Calculate expected back amount (simple interest)
$principal = floatval($loan['loan_amount']);
$rate = floatval($loan['interest_rate']);
$term_type = $loan['loan_term_type'];
$term = $term_type === 'weeks' ? intval($loan['loan_term_weeks']) : intval($loan['loan_term_months']);
$term_days = $term_type === 'weeks' ? $term * 7 : $term * 30;
$expected = $principal + ($principal * $rate / 100 * ($term_type === 'weeks' ? $term / 4.2857 : $term));

// Determine payment interval

$interval = isset($_GET['interval_type']) ? strtolower(trim($_GET['interval_type'])) : 'monthly';
$custom_days = isset($_GET['custom_days']) ? intval($_GET['custom_days']) : 0;
if ($interval === 'custom' && $custom_days > 0) {
    $interval_days = $custom_days;
    $num_payments = ceil($term_days / $interval_days);
} elseif ($interval === 'fortnight') {
    $interval_days = 14;
    $num_payments = ceil($term_days / 14);
} elseif ($interval === 'daily') {
    $interval_days = 1;
    $num_payments = $term_days;
} elseif ($interval === 'weekly') {
    $interval_days = 7;
    $num_payments = ceil($term_days / 7);
} else {
    $interval_days = 30;
    $num_payments = ceil($term_days / 30);
}

$installment = round($expected / $num_payments, 2);

// Calculate payment plan
$plan = [];
$balance = $expected;
$start_date = $loan['disbursement_date'] ?: $loan['application_date'];
$start = strtotime($start_date);
for ($i = 0; $i < $num_payments; $i++) {
    $pay_date = date('M d, Y', strtotime("+" . ($i * $interval_days) . " days", $start));
    $amt = ($i == $num_payments - 1) ? round($balance, 2) : $installment;
    $balance = round($balance - $amt, 2);
    $plan[] = [
        'date' => $pay_date,
        'amount' => $amt,
        'balance' => max($balance, 0)
    ];
}

// PDF Generation
class PlanPDF extends FPDF {
    function Header() {
        global $logo_path, $company_name;
        if ($logo_path) {
            $this->Image($logo_path, 10, 10, 30);
        }
        $this->SetFont('Arial', 'B', 18);
        $this->SetTextColor(30, 58, 138);
        $this->Cell(0, 12, $company_name, 0, 1, 'C');
        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor(220, 20, 60);
        $this->Cell(0, 10, 'Payment Plan', 0, 1, 'C');
        $this->Ln(2);
    }
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 10);
        $this->SetTextColor(128, 128, 128);
        $this->Cell(0, 10, chr(169) . ' ' . date('Y') . ' ' . APP_NAME . '. All rights reserved.', 0, 0, 'C');
    }
}

$company_name = defined('APP_NAME') ? APP_NAME : 'Company';
$logo_paths = [
    __DIR__ . '/../image/LMS.png',
    __DIR__ . '/../assets/images/logo.png',
    __DIR__ . '/../assets/images/LMS.png',
    __DIR__ . '/../image/logo.png'
];
$logo_path = null;
foreach ($logo_paths as $path) {
    if (file_exists($path)) {
        $logo_path = $path;
        break;
    }
}

$pdf = new PlanPDF('P', 'mm', 'A4');
$pdf->SetTitle('Payment Plan - ' . $loan['customer_name']);
$pdf->SetAuthor($company_name);
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 13);
$pdf->SetTextColor(30, 58, 138);
$pdf->Cell(0, 10, 'Loan Details', 0, 1, 'L');
$pdf->SetFont('Arial', '', 11);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(50, 8, 'Name:', 1, 0, 'L', true);
$pdf->Cell(0, 8, $loan['customer_name'], 1, 1, 'L');
$pdf->Cell(50, 8, 'Amount Borrowed:', 1, 0, 'L', true);
$pdf->Cell(0, 8, number_format($principal, 2), 1, 1, 'L');
$pdf->Cell(50, 8, 'Rate (%):', 1, 0, 'L', true);
$pdf->Cell(0, 8, number_format($rate, 2), 1, 1, 'L');
$pdf->Cell(50, 8, 'Expected:', 1, 0, 'L', true);
$pdf->Cell(0, 8, number_format($expected, 2), 1, 1, 'L');
$pdf->Cell(50, 8, 'Term:', 1, 0, 'L', true);
$pdf->Cell(0, 8, $term . ' ' . ($term_type === 'weeks' ? 'Weeks' : 'Months'), 1, 1, 'L');
$pdf->Cell(50, 8, 'Payback Date:', 1, 0, 'L', true);
$pdf->Cell(0, 8, date('M d, Y', strtotime("+{$term_days} days", strtotime($start_date))), 1, 1, 'L');
$pdf->Ln(8);

$pdf->SetFont('Arial', 'B', 13);
$pdf->SetTextColor(30, 58, 138);
$pdf->Cell(0, 10, 'Payment Plan', 0, 1, 'L');
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetFillColor(30, 58, 138);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(50, 8, 'Date', 1, 0, 'C', true);
$pdf->Cell(50, 8, 'Amount', 1, 0, 'C', true);
$pdf->Cell(50, 8, 'Balance', 1, 1, 'C', true);
$pdf->SetFont('Arial', '', 11);
$pdf->SetTextColor(0, 0, 0);
foreach ($plan as $row) {
    $pdf->Cell(50, 8, $row['date'], 1, 0, 'C');
    $pdf->Cell(50, 8, number_format($row['amount'], 2), 1, 0, 'C');
    $pdf->Cell(50, 8, number_format($row['balance'], 2), 1, 1, 'C');
}
$pdf->Output('D', 'payment_plan_' . $loan_id . '_' . date('Y-m-d_H-i-s') . '.pdf');
exit;
