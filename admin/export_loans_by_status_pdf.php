<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdmin();

$fpdf_path = __DIR__ . '/../includes/fpdf/fpdf.php';
if (!file_exists($fpdf_path)) {
    die('Error: FPDF library not found');
}

require_once($fpdf_path);

// Get selected statuses from POST request
$selected_statuses = isset($_POST['statuses']) ? $_POST['statuses'] : [];

$selected_statuses = array_filter($selected_statuses, function($status) {
    return in_array($status, ['pending', 'rejected', 'active', 'completed', 'overdue']);
});

if (empty($selected_statuses)) {
    header("Location: dashboard.php");
    exit();
}

// Get loans with selected statuses
try {
    $placeholders = implode(',', array_fill(0, count($selected_statuses), '?'));
    $col_check = $pdo->query("SHOW COLUMNS FROM loans LIKE 'loan_term_type'")->fetch();
    if ($col_check) {
        $query = "
            SELECT l.*, c.customer_name, c.national_id, u.username as officer_name,
                   CASE 
                       WHEN l.loan_term_type = 'weeks' THEN CONCAT(l.loan_term_weeks, ' weeks')
                       ELSE CONCAT(COALESCE(l.loan_term_months, 0), ' months')
                   END as term_display,
                   CASE 
                       WHEN l.loan_term_type = 'weeks' THEN DATE_ADD(COALESCE(l.disbursement_date, l.application_date), INTERVAL l.loan_term_weeks WEEK)
                       ELSE DATE_ADD(COALESCE(l.disbursement_date, l.application_date), INTERVAL COALESCE(l.loan_term_months, 0) MONTH)
                   END as payback_date,
                   COALESCE(SUM(lp.payment_amount), 0) as total_paid
            FROM loans l
            JOIN customers c ON l.customer_id = c.customer_id
            LEFT JOIN users u ON l.officer_id = u.user_id
            LEFT JOIN loan_payments lp ON l.loan_id = lp.loan_id
            WHERE l.status IN ($placeholders)
            GROUP BY l.loan_id
            ORDER BY l.created_at DESC
        ";
    } else {
        $query = "
            SELECT l.*, c.customer_name, c.national_id, u.username as officer_name,
                   CONCAT(COALESCE(l.loan_term_months, 0), ' months') as term_display,
                   DATE_ADD(COALESCE(l.disbursement_date, l.application_date), INTERVAL COALESCE(l.loan_term_months, 0) MONTH) as payback_date,
                   COALESCE(SUM(lp.payment_amount), 0) as total_paid
            FROM loans l
            JOIN customers c ON l.customer_id = c.customer_id
            LEFT JOIN users u ON l.officer_id = u.user_id
            LEFT JOIN loan_payments lp ON l.loan_id = lp.loan_id
            WHERE l.status IN ($placeholders)
            GROUP BY l.loan_id
            ORDER BY l.created_at DESC
        ";
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($selected_statuses);
    $loans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    die('Error: ' . $e->getMessage());
}

// Create PDF
class PDFWithFooter extends FPDF {
    private $title = '';
    
    public function setTitle($title) {
        $this->title = $title;
    }
    
    public function Header() {
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(30, 58, 138);
        $this->Cell(0, 10, $this->title, 0, 1, 'C');
        $this->SetTextColor(0, 0, 0);
        $this->Ln(3);
    }
    
    public function Footer() {
        $this->SetY(-18);
        $this->SetFont('Arial', 'I', 10);
        $this->SetTextColor(128, 128, 128);
        $copy = chr(169) . ' ' . date('Y') . ' ' . APP_NAME . '. All rights reserved.';
        $this->Cell(0, 10, $copy, 0, 0, 'C');
    }
}

$pdf = new PDFWithFooter('L', 'mm', 'A4'); // Landscape for better table layout
$pdf->SetTitle('Loans Report - ' . implode(', ', $selected_statuses));
$pdf->SetAuthor(APP_NAME);
$pdf->SetAutoPageBreak(true, 25);

// Try to add logo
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

// Add first page
$pdf->AddPage();

// Logo and header
if ($logo_path) {
    $pdf->Image($logo_path, 10, 8, 30);
}
$pdf->SetFont('Arial', 'B', 18);
$pdf->SetTextColor(30, 58, 138);
$pdf->SetXY($logo_path ? 45 : 10, 10);
$pdf->Cell(0, 10, 'Loans Report by Status', 0, 1);

// Report info
$pdf->SetFont('Arial', '', 10);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 5, 'Report Generated: ' . date('F j, Y H:i'), 0, 1);
$pdf->Cell(0, 5, 'Status Filter: ' . implode(', ', array_map('ucfirst', $selected_statuses)), 0, 1);
$pdf->Cell(0, 5, 'Total Loans: ' . count($loans), 0, 1);
$pdf->Ln(5);

// Table headers
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(30, 58, 138);
$pdf->SetTextColor(255, 255, 255);

$pdf->Cell(15, 7, 'Loan ID', 1, 0, 'C', true);
$pdf->Cell(30, 7, 'Customer', 1, 0, 'L', true);
$pdf->Cell(20, 7, 'National ID', 1, 0, 'L', true);
$pdf->Cell(25, 7, 'Amount', 1, 0, 'R', true);
$pdf->Cell(12, 7, 'Int %', 1, 0, 'R', true);
$pdf->Cell(18, 7, 'Term', 1, 0, 'C', true);
$pdf->Cell(20, 7, 'Officer', 1, 0, 'L', true);
$pdf->Cell(22, 7, 'Status', 1, 0, 'C', true);
$pdf->Cell(20, 7, 'App Date', 1, 0, 'C', true);
$pdf->Cell(20, 7, 'Payback', 1, 0, 'C', true);
$pdf->Cell(22, 7, 'Total Paid', 1, 0, 'R', true);
$pdf->Cell(22, 7, 'Balance', 1, 1, 'R', true);

// Table rows
$pdf->SetFont('Arial', '', 8);
$pdf->SetTextColor(0, 0, 0);
$total_loan_amount = 0;
$total_paid = 0;
$total_balance = 0;

$row_count = 0;
foreach ($loans as $loan) {
    // Add new page if needed
    if ($row_count > 20) {
        $pdf->AddPage();
        // Repeat headers
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetFillColor(30, 58, 138);
        $pdf->SetTextColor(255, 255, 255);
        
        $pdf->Cell(15, 7, 'Loan ID', 1, 0, 'C', true);
        $pdf->Cell(30, 7, 'Customer', 1, 0, 'L', true);
        $pdf->Cell(20, 7, 'National ID', 1, 0, 'L', true);
        $pdf->Cell(25, 7, 'Amount', 1, 0, 'R', true);
        $pdf->Cell(12, 7, 'Int %', 1, 0, 'R', true);
        $pdf->Cell(18, 7, 'Term', 1, 0, 'C', true);
        $pdf->Cell(20, 7, 'Officer', 1, 0, 'L', true);
        $pdf->Cell(22, 7, 'Status', 1, 0, 'C', true);
        $pdf->Cell(20, 7, 'App Date', 1, 0, 'C', true);
        $pdf->Cell(20, 7, 'Payback', 1, 0, 'C', true);
        $pdf->Cell(22, 7, 'Total Paid', 1, 0, 'R', true);
        $pdf->Cell(22, 7, 'Balance', 1, 1, 'R', true);
        
        $pdf->SetFont('Arial', '', 8);
        $pdf->SetTextColor(0, 0, 0);
        $row_count = 0;
    }
    
    $loan_amount = floatval($loan['loan_amount']);
    $paid = floatval($loan['total_paid']);
    $balance = $loan_amount - $paid;
    
    $total_loan_amount += $loan_amount;
    $total_paid += $paid;
    $total_balance += $balance;
    
    $payback_date = $loan['payback_date'] ? date('m/d/Y', strtotime($loan['payback_date'])) : 'N/A';
    
    // Alternate row colors for readability
    if ($row_count % 2 == 0) {
        $pdf->SetFillColor(245, 245, 245);
    } else {
        $pdf->SetFillColor(255, 255, 255);
    }
    
    $pdf->Cell(15, 6, $loan['loan_id'], 1, 0, 'C', true);
    $pdf->Cell(30, 6, substr($loan['customer_name'], 0, 20), 1, 0, 'L', true);
    $pdf->Cell(20, 6, substr($loan['national_id'], 0, 12), 1, 0, 'L', true);
    $pdf->Cell(25, 6, formatCurrency($loan_amount), 1, 0, 'R', true);
    $pdf->Cell(12, 6, number_format($loan['interest_rate'], 2), 1, 0, 'R', true);
    $pdf->Cell(18, 6, $loan['term_display'], 1, 0, 'C', true);
    $pdf->Cell(20, 6, substr($loan['officer_name'] ?: 'Unassigned', 0, 12), 1, 0, 'L', true);
    $pdf->Cell(22, 6, ucfirst($loan['status']), 1, 0, 'C', true);
    $pdf->Cell(20, 6, date('m/d/Y', strtotime($loan['application_date'])), 1, 0, 'C', true);
    $pdf->Cell(20, 6, $payback_date, 1, 0, 'C', true);
    $pdf->Cell(22, 6, formatCurrency($paid), 1, 0, 'R', true);
    $pdf->Cell(22, 6, formatCurrency($balance), 1, 1, 'R', true);
    
    $row_count++;
}

// Totals row
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(30, 58, 138);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(15, 7, '', 1, 0, 'C', true);
$pdf->Cell(30, 7, '', 1, 0, 'L', true);
$pdf->Cell(20, 7, 'TOTALS:', 1, 0, 'L', true);
$pdf->Cell(25, 7, formatCurrency($total_loan_amount), 1, 0, 'R', true);
$pdf->Cell(12, 7, '', 1, 0, 'R', true);
$pdf->Cell(18, 7, '', 1, 0, 'C', true);
$pdf->Cell(20, 7, '', 1, 0, 'L', true);
$pdf->Cell(22, 7, '', 1, 0, 'C', true);
$pdf->Cell(20, 7, '', 1, 0, 'C', true);
$pdf->Cell(20, 7, '', 1, 0, 'C', true);
$pdf->Cell(22, 7, formatCurrency($total_paid), 1, 0, 'R', true);
$pdf->Cell(22, 7, formatCurrency($total_balance), 1, 1, 'R', true);

// Generate PDF and force download
$filename = 'Loans_Report_' . implode('_', array_map('ucfirst', $selected_statuses)) . '_' . date('Y-m-d_H-i-s') . '.pdf';
$pdf->Output('D', $filename);
exit();
?>
