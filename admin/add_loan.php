<?php
session_start();
require_once '../config.php';
require_once '../functions.php';
requireAdminOrOfficer();

$is_admin = isAdmin();
$user_id = $_SESSION['user_id'];
$errors = [];
$success = false;

// Get customer_id from URL
$customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;

if (!$customer_id) {
    header("Location: customers.php");
    exit();
}

// Get customer details
$customer = getCustomerById($customer_id);
if (!$customer) {
    header("Location: customers.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($customer['is_flagged'])) {
        $errors[] = "This customer is flagged by admin. Transactions are blocked until restored.";
    }
    $loan_amount = !empty($_POST['loan_amount']) ? floatval($_POST['loan_amount']) : null;
    // Accept interest rate from form (stored as percent or decimal). Fall back to default.
    $interest_rate = isset($_POST['interest_rate']) ? floatval($_POST['interest_rate']) : DEFAULT_INTEREST_RATE;
    $loan_term_type = !empty($_POST['loan_term_type']) ? sanitize($_POST['loan_term_type']) : 'months';
    $loan_term_months = !empty($_POST['loan_term_months']) ? intval($_POST['loan_term_months']) : null;
    $loan_term_weeks = !empty($_POST['loan_term_weeks']) ? intval($_POST['loan_term_weeks']) : null;
    $application_date = date('Y-m-d');
    $loan_purpose = sanitize($_POST['loan_purpose'] ?? '');
    // Security/collateral (minimal required field)
    $security = sanitize($_POST['security'] ?? '');
    
    // Validation
    if (empty($loan_amount) || $loan_amount < 1000) {
        $errors[] = "Loan amount must be at least UGX 1,000";
    }
    
    if ($loan_term_type === 'weeks') {
        if (empty($loan_term_weeks) || $loan_term_weeks < 1 || $loan_term_weeks > 260) {
            $errors[] = "Loan term must be between 1 and 260 weeks";
        }
    } else {
        if (empty($loan_term_months) || $loan_term_months < 1 || $loan_term_months > 60) {
            $errors[] = "Loan term must be between 1 and 60 months";
        }
    }
    
    // Validate application date (no backdating) - using today's date
    $date_validation = validateApplicationDate($application_date);
    if (empty($errors)) {
        if (function_exists('tableExists') && tableExists('loans')) {
            try {
                $officer_id = $is_admin ? $user_id : $user_id;
                
                // Check if loan_term_type columns exist
                $col_check = $pdo->query("SHOW COLUMNS FROM loans LIKE 'loan_term_type'")->fetch();
                
                if ($col_check) {
                    $stmt = $pdo->prepare("\n                        INSERT INTO loans (customer_id, officer_id, loan_amount, interest_rate, loan_term_type, loan_term_months, loan_term_weeks, purpose, application_date, status)\n                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')\n                    ");
                    $stmt->execute([
                        $customer_id, 
                        $officer_id, 
                        $loan_amount, 
                        $interest_rate, 
                        $loan_term_type,
                        $loan_term_months,
                        $loan_term_weeks,
                        $loan_purpose, 
                        $application_date
                    ]);
                } else {
                    // Fallback for older schema
                    $stmt = $pdo->prepare("\n                        INSERT INTO loans (customer_id, officer_id, loan_amount, interest_rate, loan_term_months, purpose, application_date, status)\n                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')\n                    ");
                    $stmt->execute([
                        $customer_id, 
                        $officer_id, 
                        $loan_amount, 
                        $interest_rate, 
                        $loan_term_months,
                        $loan_purpose, 
                        $application_date
                    ]);
                }
                
                $loan_id = $pdo->lastInsertId();
                
                // Generate loan schedule
                if (function_exists('generateLoanSchedule')) {
                    if ($loan_term_type === 'weeks') {
                        generateLoanSchedule($loan_id, $loan_amount, $interest_rate, $loan_term_weeks, $application_date, 'weeks');
                    } else {
                        generateLoanSchedule($loan_id, $loan_amount, $interest_rate, $loan_term_months, $application_date, 'months');
                    }
                }
                
                logAudit($user_id, 'Create Loan', 'loans', $loan_id, null, ['customer_id' => $customer_id, 'amount' => $loan_amount]);

                // Save security to customer record if provided
                if (!empty($security)) {
                    try {
                        $upd = $pdo->prepare("UPDATE customers SET security = ? WHERE customer_id = ?");
                        $upd->execute([$security, $customer_id]);
                    } catch (PDOException $e) {
                        error_log("Failed to update customer security: " . $e->getMessage());
                    }
                }

                // Handle file uploads (customer documents) - reuse existing upload helper
                if (isset($_FILES['customer_documents']) && !empty($_FILES['customer_documents']['name'])) {
                    $uploaded_files = $_FILES['customer_documents'];
                    $is_array = is_array($uploaded_files['name']);
                    $file_count = $is_array ? count($uploaded_files['name']) : 1;

                    for ($i = 0; $i < $file_count; $i++) {
                        $file_error = $is_array ? $uploaded_files['error'][$i] : $uploaded_files['error'];

                        if ($file_error === UPLOAD_ERR_OK) {
                            $file = [
                                'name' => $is_array ? $uploaded_files['name'][$i] : $uploaded_files['name'],
                                'type' => $is_array ? $uploaded_files['type'][$i] : $uploaded_files['type'],
                                'tmp_name' => $is_array ? $uploaded_files['tmp_name'][$i] : $uploaded_files['tmp_name'],
                                'error' => $file_error,
                                'size' => $is_array ? $uploaded_files['size'][$i] : $uploaded_files['size']
                            ];

                            $description = sanitize($_POST['document_descriptions'][$i] ?? '');
                            $upload_result = uploadCustomerDocument($customer_id, $file, $description, $_SESSION['user_id']);
                            if (!$upload_result['success']) {
                                error_log("File upload failed for customer $customer_id: " . $upload_result['message']);
                                // non-fatal - continue
                            }
                        }
                    }
                }
                
                // Notify admin if officer created the loan
                if (!$is_admin) {
                    try {
                        $admin_users = $pdo->query("SELECT user_id FROM users WHERE user_type = 'admin' AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
                        foreach ($admin_users as $admin_id) {
                            sendNotification(
                                $admin_id,
                                'New Loan Application Pending Approval',
                                "Officer " . htmlspecialchars($_SESSION['username'] ?? 'Unknown') . " has created a new loan application #$loan_id for customer '" . htmlspecialchars($customer['customer_name']) . "' with amount " . formatCurrency($loan_amount, true) . ". Please review and approve.",
                                'system',
                                $_SESSION['user_id']
                            );
                        }
                    } catch (PDOException $e) {
                        error_log("Failed to send notification: " . $e->getMessage());
                    }
                }
                
                header("Location: customer_account.php?id=$customer_id&success=loan_added");
                exit();
            } catch (PDOException $e) {
                $errors[] = "Error creating loan: " . $e->getMessage();
            }
        } else {
            $errors[] = "Database schema incomplete (missing loans table). Please import the schema.";
        }
    }

    // Close POST handler
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Loan - <?php echo htmlspecialchars($customer['customer_name']); ?> - <?php echo APP_NAME; ?></title>
    <link rel="icon" type="image/png" href="../assets/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo time(); ?>">
    <?php include '../includes/theme_support.php'; ?>
</head>
<body class="theme-<?php echo $current_theme; ?>">
    <div class="admin-container">
        <?php 
        $user_type = $is_admin ? 'admin' : 'officer';
        $app_name = APP_NAME;
        $app_version = APP_VERSION;
        $base_path = '../';
        include '../includes/sidebar_template.php'; 
        ?>
        
        <div class="admin-main">
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-file-invoice-dollar"></i> Add New Loan</h1>
                    <p>Create a new loan application for <?php echo htmlspecialchars($customer['customer_name']); ?></p>
                </div>
                <div>
                    <a href="customer_account.php?id=<?php echo $customer_id; ?>" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Customer
                    </a>
                </div>
            </div>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <div>
                        <?php foreach ($errors as $error): ?>
                            <p><?php echo htmlspecialchars($error); ?></p>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Loan Application Details</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="loan_amount">Loan Amount (UGX) <span class="required-indicator">*</span></label>
                                <input type="number" name="loan_amount" id="loan_amount" class="form-control" min="1000" step="0.01" required placeholder="Enter loan amount (minimum: 1,000)">
                            </div>
                            <div class="form-group">
                                <label for="interest_rate">Interest Rate (%) <span class="required-indicator">*</span></label>
                                <input type="number" name="interest_rate" id="interest_rate" class="form-control" min="0" max="100" step="0.01" value="<?php echo htmlspecialchars(DEFAULT_INTEREST_RATE); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="loan_term_type">Loan Term Type <span class="required-indicator">*</span></label>
                                <select name="loan_term_type" id="loan_term_type" class="form-control" required onchange="toggleTermInput()">
                                    <option value="months">Months</option>
                                    <option value="weeks">Weeks</option>
                                </select>
                            </div>
                            
                            <div class="form-group" id="term_months_group">
                                <label for="loan_term_months" id="term_months_label">Loan Term <span class="required-indicator">*</span></label>
                                <input type="number" name="loan_term_months" id="loan_term_months" class="form-control" min="1" max="60" placeholder="Enter loan term (1-60)">
                            </div>
                            
                            <div class="form-group" id="term_weeks_group" style="display: none;">
                                <label for="loan_term_weeks" id="term_weeks_label">Loan Term (Weeks) <span class="required-indicator">*</span></label>
                                <input type="number" name="loan_term_weeks" id="loan_term_weeks" class="form-control" min="1" max="260" placeholder="Enter loan term (1-260)">
                            </div>
                            
                            <div class="form-group">
                                <label for="application_date">Application Date <span class="required-indicator">*</span></label>
                                <input type="date" name="application_date" id="application_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="loan_purpose">Loan Purpose (optional)</label>
                            <textarea name="loan_purpose" id="loan_purpose" class="form-control" rows="2" placeholder="Optional: brief purpose"></textarea>
                        </div>

                        <div class="form-group">
                            <label for="security">Security/Collateral <span class="required-indicator">*</span></label>
                            <textarea name="security" id="security" class="form-control" rows="3" placeholder="Describe the security item provided by the client (e.g., land title, vehicle logbook, etc.)" required></textarea>
                        </div>

                        <div class="form-group">
                            <label for="customer_documents">Upload Documents/Pictures</label>
                            <input type="file" name="customer_documents[]" id="customer_documents" class="form-control" multiple accept="image/*,.pdf,.doc,.docx">
                            <div class="help-text">You can upload multiple files. Allowed: Images (JPG, PNG, GIF) and Documents (PDF, DOCX). Max 10MB per file.</div>
                            <div id="file-list" style="margin-top: 1rem;"></div>
                        </div>

                        <div id="document-descriptions" style="display: none;"></div>

                        <!-- Loan Summary (placed above submit) -->
                        <div class="card" style="margin-top: var(--spacing-lg);">
                            <div class="card-header">
                                <h2 class="card-title">Loan Summary</h2>
                            </div>
                            <div class="card-body">
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--spacing-md);">
                                    <div style="padding: var(--spacing-md); background: var(--light-bg); border-radius: var(--border-radius);">
                                        <p style="color: var(--text-secondary); margin: 0; font-size: 14px;">Principal Amount</p>
                                        <p style="font-size: 24px; font-weight: bold; margin: var(--spacing-xs) 0; color: var(--primary-color);" id="summary_amount">UGX 0</p>
                                    </div>
                                    <div style="padding: var(--spacing-md); background: var(--light-bg); border-radius: var(--border-radius);">
                                        <p style="color: var(--text-secondary); margin: 0; font-size: 14px;">Interest Rate</p>
                                        <p style="font-size: 24px; font-weight: bold; margin: var(--spacing-xs) 0;" id="summary_rate">0%</p>
                                    </div>
                                    <div style="padding: var(--spacing-md); background: var(--light-bg); border-radius: var(--border-radius);">
                                        <p style="color: var(--text-secondary); margin: 0; font-size: 14px;">Loan Term</p>
                                        <p style="font-size: 24px; font-weight: bold; margin: var(--spacing-xs) 0;" id="summary_term">-</p>
                                    </div>
                                    <div style="padding: var(--spacing-md); background: var(--light-bg); border-radius: var(--border-radius);">
                                        <p style="color: var(--text-secondary); margin: 0; font-size: 14px;">Total Interest</p>
                                        <p style="font-size: 24px; font-weight: bold; margin: var(--spacing-xs) 0; color: var(--success-color);" id="summary_interest">UGX 0</p>
                                    </div>
                                    <div style="padding: var(--spacing-md); background: var(--light-bg); border-radius: var(--border-radius); grid-column: 1 / -1;">
                                        <p style="color: var(--text-secondary); margin: 0; font-size: 14px;">Expected Total Repayment (Principal + Interest)</p>
                                        <p style="font-size: 28px; font-weight: bold; margin: var(--spacing-xs) 0; color: var(--info-color);" id="summary_total">UGX 0</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: var(--spacing-md); justify-content: flex-end; margin-top: var(--spacing-lg);">
                            <a href="customer_account.php?id=<?php echo $customer_id; ?>" class="btn btn-outline">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Create Loan Application
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function toggleTermInput() {
            const termType = document.getElementById('loan_term_type').value;
            const monthsGroup = document.getElementById('term_months_group');
            const weeksGroup = document.getElementById('term_weeks_group');
            const monthsInput = document.getElementById('loan_term_months');
            const weeksInput = document.getElementById('loan_term_weeks');
            
            if (termType === 'weeks') {
                monthsGroup.style.display = 'none';
                weeksGroup.style.display = 'block';
                monthsInput.removeAttribute('required');
                weeksInput.setAttribute('required', 'required');
            } else {
                monthsGroup.style.display = 'block';
                weeksGroup.style.display = 'none';
                weeksInput.removeAttribute('required');
                monthsInput.setAttribute('required', 'required');
            }
        }

        // File upload handling for multi-file input
        const custFilesInput = document.getElementById('customer_documents');
        if (custFilesInput) {
            custFilesInput.addEventListener('change', function(e) {
                const files = e.target.files;
                const fileList = document.getElementById('file-list');
                const descriptionsDiv = document.getElementById('document-descriptions');
                fileList.innerHTML = '';
                descriptionsDiv.innerHTML = '';

                if (files.length > 0) {
                    descriptionsDiv.style.display = 'block';
                    Array.from(files).forEach((file, index) => {
                        const fileItem = document.createElement('div');
                        fileItem.style.cssText = 'padding: 0.5rem; background: #f3f4f6; border-radius: 4px; margin-bottom: 0.5rem; display: flex; justify-content: space-between; align-items: center;';
                        fileItem.innerHTML = `<span><i class="fas fa-file"></i> ${file.name} (${(file.size / 1024).toFixed(2)} KB)</span>`;
                        fileList.appendChild(fileItem);

                        const descInput = document.createElement('input');
                        descInput.type = 'text';
                        descInput.name = 'document_descriptions[]';
                        descInput.className = 'form-control';
                        descInput.style.cssText = 'margin-bottom: 0.5rem;';
                        descInput.placeholder = `Description for ${file.name} (optional)`;
                        descriptionsDiv.appendChild(descInput);
                    });
                } else {
                    descriptionsDiv.style.display = 'none';
                }
            });
        }
        // Function to format currency
        function formatCurrency(amount) {
            return new Intl.NumberFormat('en-UG', {
                style: 'currency',
                currency: 'UGX',
                minimumFractionDigits: 0
            }).format(amount);
        }

        // Update loan summary on form input change
        function updateLoanSummary() {
            const amount = parseFloat(document.getElementById('loan_amount').value) || 0;
            // Read interest rate input; allow either percent (e.g. 5) or decimal (0.05)
            const rawRate = parseFloat(document.getElementById('interest_rate').value) || 0;
            const interestRateForCalc = rawRate >= 1 ? (rawRate / 100) : rawRate;
            const termType = document.getElementById('loan_term_type').value;
            const termMonths = parseInt(document.getElementById('loan_term_months').value) || 0;
            const termWeeks = parseInt(document.getElementById('loan_term_weeks').value) || 0;

            // Display amount
            document.getElementById('summary_amount').textContent = formatCurrency(amount);

            // Display interest rate (show as percent)
            document.getElementById('summary_rate').textContent = (rawRate >= 1 ? rawRate.toFixed(2) : (rawRate*100).toFixed(2)) + '%';

            // Display term
            if (termType === 'weeks') {
                document.getElementById('summary_term').textContent = termWeeks + ' weeks';
            } else {
                document.getElementById('summary_term').textContent = termMonths + ' months';
            }

            // Calculate interest: interest = (rate * principal) * duration
            // Duration is in months or weeks depending on termType
            const duration = termType === 'weeks' ? termWeeks : termMonths;
            const totalInterest = (interestRateForCalc * amount) * duration;
            document.getElementById('summary_interest').textContent = formatCurrency(totalInterest);

            // Calculate total payback
            const totalPayback = amount + totalInterest;
            document.getElementById('summary_total').textContent = formatCurrency(totalPayback);
        }

        // Add event listeners for loan summary updates
        document.addEventListener('DOMContentLoaded', function() {
            try { toggleTermInput(); } catch (e) {}
            
            // Update summary on input changes
            const loanAmount = document.getElementById('loan_amount');
            const interestInput = document.getElementById('interest_rate');
            const termType = document.getElementById('loan_term_type');
            const termMonths = document.getElementById('loan_term_months');
            const termWeeks = document.getElementById('loan_term_weeks');

            if (loanAmount) loanAmount.addEventListener('input', updateLoanSummary);
            if (interestInput) interestInput.addEventListener('input', updateLoanSummary);
            if (termType) termType.addEventListener('change', updateLoanSummary);
            if (termMonths) termMonths.addEventListener('input', updateLoanSummary);
            if (termWeeks) termWeeks.addEventListener('input', updateLoanSummary);

            // Initial update
            updateLoanSummary();
        });
    </script>
</body>
</html>

