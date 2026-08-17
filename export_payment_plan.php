<?php
// DEBUG: Show all errors (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// export_payment_plan.php
require_once 'config.php';
require_once 'functions.php';
require_once 'includes/fpdf/fpdf.php';

// Validate input

$loan_id = isset($_GET['loan_id']) ? intval($_GET['loan_id']) : 0;
$interval_type = isset($_GET['interval_type']) ? $_GET['interval_type'] : 'weekly';
$custom_days = (isset($_GET['custom_days']) && $_GET['custom_days'] !== '') ? intval($_GET['custom_days']) : null;


if (!$loan_id) {
    echo '<h2>Invalid loan ID</h2>';
    exit;
}

$loan = getLoanById($loan_id);
if (!$loan) {
    echo '<h2>Loan not found</h2>';
    exit;
}

$customer = getCustomerById($loan['customer_id']);
if (!$customer) {
    echo '<h2>Customer not found</h2>';
    exit;
}

// Generate payment plan
$plan = generateFlexiblePaymentPlan($loan, $interval_type, $custom_days);


// Company details (updated)
$company_name = 'Loan Management System';
$company_logo = __DIR__ . '/image/LMS.png'; // Use LMS.png as the company logo
$company_address = 'P.O. Box 175874 Kampala GPO';
$company_contact = '+256 700 469-393 | +256 789 919-603';
$company_email = 'support@yourdomain.com';


class PDFWithFooter extends FPDF {
    function Header() {
        global $company_logo, $company_name, $company_address, $company_contact, $company_email;
        // Logo on top left
        $logoWidth = 30;
        $logoHeight = 0; // auto
        $logoY = 10;
        if (file_exists($company_logo)) {
            $this->Image($company_logo, 10, $logoY, $logoWidth, $logoHeight);
        }
        // Move to the right for company details
        $this->SetXY(10 + $logoWidth + 5, $logoY);
        $this->SetFont('Arial', 'B', 18);
        $this->SetTextColor(30, 58, 138); // Company blue
        $this->Cell(0, 10, $company_name, 0, 1, 'L');
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(0, 0, 0);
        $this->SetX(10 + $logoWidth + 5);
        $this->Cell(0, 6, $company_address, 0, 1, 'L');
        $this->SetX(10 + $logoWidth + 5);
        $this->Cell(0, 6, $company_contact, 0, 1, 'L');
        $this->SetX(10 + $logoWidth + 5);
        $this->Cell(0, 6, $company_email, 0, 1, 'L');
        $this->Ln(6);
    }
    function Footer() {
        $this->SetY(-18);
        $this->SetFont('Arial', 'I', 10);
        $this->SetTextColor(128, 128, 128);
        $copy = chr(169) . ' ' . date('Y') . ' Loan Management System. All rights reserved.';
        $this->Cell(0, 10, $copy, 0, 0, 'C');
    }
}

$pdf = new PDFWithFooter();
$pdf->AddPage();

// Customer/Loan details
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetTextColor(30, 58, 138);
$pdf->Cell(0, 8, 'Customer & Loan Details', 0, 1);
$pdf->SetFont('Arial', '', 10);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(50, 7, 'Name:', 0, 0); $pdf->Cell(0, 7, $customer['customer_name'], 0, 1);
$pdf->Cell(50, 7, 'Phone:', 0, 0); $pdf->Cell(0, 7, $customer['phone'], 0, 1);
$pdf->Cell(50, 7, 'Loan Amount:', 0, 0); $pdf->Cell(0, 7, formatCurrency($loan['loan_amount']), 0, 1);
$pdf->Cell(50, 7, 'Interest Rate:', 0, 0); $pdf->Cell(0, 7, $loan['interest_rate'] . '%', 0, 1);
// Show correct term
$term_display = '';
if (isset($loan['loan_term_type']) && $loan['loan_term_type'] === 'weeks') {
    $term_display = (isset($loan['loan_term_weeks']) ? $loan['loan_term_weeks'] : 0) . ' weeks';
} else {
    $term_display = (isset($loan['loan_term_months']) ? $loan['loan_term_months'] : 0) . ' months';
}
$pdf->Cell(50, 7, 'Term:', 0, 0); $pdf->Cell(0, 7, $term_display, 0, 1);
$pdf->Cell(50, 7, 'Expected Return:', 0, 0); $pdf->Cell(0, 7, formatCurrency($plan['expected_return']), 0, 1);
$pdf->Cell(50, 7, 'Start Date:', 0, 0); $pdf->Cell(0, 7, date('d-m-Y', strtotime($plan['start_date'])), 0, 1);
$pdf->Ln(6);


// Payment Plan Table
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetTextColor(30, 58, 138);
$pdf->Cell(0, 8, 'Payment Plan', 0, 1);
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(30, 58, 138);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(40, 7, 'Date', 1, 0, 'C', true);
$pdf->Cell(40, 7, 'Amount', 1, 0, 'C', true);
$pdf->Cell(40, 7, 'Balance', 1, 1, 'C', true);
$pdf->SetFont('Arial', '', 10);
$pdf->SetTextColor(0, 0, 0);
foreach ($plan['schedule'] as $row) {
    $pdf->Cell(40, 7, date('d-m-Y', strtotime($row['date'])), 1);
    $pdf->Cell(40, 7, formatCurrency($row['amount']), 1);
    $pdf->Cell(40, 7, formatCurrency($row['balance']), 1);
    $pdf->Ln();
}
$pdf->Ln(8);

// Clean output buffer to prevent whitespace issues
if (ob_get_length()) ob_end_clean();
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="Payment_Plan_Loan_' . $loan_id . '.pdf"');
$pdf->Output('D', 'Payment_Plan_Loan_' . $loan_id . '.pdf');
exit;
