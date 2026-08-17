<?php
// Loan Management System Functions

if (!function_exists('generateFlexiblePaymentPlan')) {
function generateFlexiblePaymentPlan($loan, $interval_type = 'weekly', $custom_days = null) {
    $amount = floatval($loan['loan_amount']);
    $rate = floatval($loan['interest_rate']);
    $term_type = isset($loan['loan_term_type']) ? $loan['loan_term_type'] : 'months';
    $months = ($term_type === 'months') ? intval($loan['loan_term_months']) : 0;
    $weeks = ($term_type === 'weeks') ? intval($loan['loan_term_weeks']) : 0;
    $start_date = isset($loan['application_date']) ? $loan['application_date'] : date('Y-m-d');
    $schedule = [];
    $interval_days = 7; // default weekly
    if ($interval_type === 'daily') $interval_days = 1;
    elseif ($interval_type === 'fortnight') $interval_days = 14;
    elseif ($interval_type === 'custom' && $custom_days) $interval_days = intval($custom_days);

    // Calculate expected return and number of payments
    if ($term_type === 'weeks' && $weeks > 0) {
        $total_days = $weeks * 7;
        $expected_return = $amount + ($amount * $rate / 100 * $weeks);
        $num_payments = ceil($total_days / $interval_days);
    } elseif ($term_type === 'months' && $months > 0) {
        $total_days = $months * 30;
        $expected_return = $amount + ($amount * $rate / 100 * $months);
        $num_payments = ceil($total_days / $interval_days);
    } else {
        // Invalid term, return empty schedule and error
        return [
            'expected_return' => 0,
            'start_date' => $start_date,
            'schedule' => [],
            'error' => 'Invalid loan term (months/weeks missing or zero)'
        ];
    }

    if ($num_payments <= 0) {
        return [
            'expected_return' => $expected_return,
            'start_date' => $start_date,
            'schedule' => [],
            'error' => 'Number of payments is zero or negative.'
        ];
    }

    $payment_amount = round($expected_return / $num_payments, 2);
    $balance = $expected_return;
    $date = new DateTime($start_date);
    for ($i = 0; $i < $num_payments; $i++) {
        $pay_date = $date->format('Y-m-d');
        $is_last = ($i == $num_payments - 1);
        $amt = $is_last ? $balance : $payment_amount;
        $schedule[] = [
            'date' => $pay_date,
            'amount' => $amt,
            'balance' => max(0, $balance - $amt)
        ];
        $balance -= $amt;
        $date->modify("+{$interval_days} days");
    }
    return [
        'expected_return' => $expected_return,
        'start_date' => $start_date,
        'schedule' => $schedule
    ];
}
}

// ============================================
// Authentication & Authorization Functions
// ============================================

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

// Check if user is officer
function isOfficer() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'officer';
}

// Check if user is customer
function isCustomer() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'customer';
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        $redirect = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : 'index.php';
        $_SESSION['redirect_url'] = $redirect;
        // Determine which login page based on current path
        $current_path = $_SERVER['PHP_SELF'] ?? '';
        if (strpos($current_path, '/admin/') !== false) {
            header("Location: login.php");
        } elseif (strpos($current_path, '/officer/') !== false) {
            header("Location: login.php");
        } else {
            header("Location: login.php");
        }
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
        // Destroy session if wrong user type
        session_destroy();
        header("Location: ../admin/login.php?error=unauthorized");
        exit();
    }
}

function requireOfficer() {
    requireLogin();
    if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'officer') {
        // Destroy session if wrong user type
        session_destroy();
        header("Location: ../officer/login.php?error=unauthorized");
        exit();
    }
}

function requireAdminOrOfficer() {
    requireLogin();
    if (!isset($_SESSION['user_type']) || ($_SESSION['user_type'] !== 'admin' && $_SESSION['user_type'] !== 'officer')) {
        // Destroy session if wrong user type
        session_destroy();
        // Determine which login page to redirect to based on current path
        $current_path = $_SERVER['PHP_SELF'] ?? '';
        if (strpos($current_path, '/admin/') !== false) {
            header("Location: ../admin/login.php?error=unauthorized");
        } elseif (strpos($current_path, '/officer/') !== false) {
            header("Location: ../officer/login.php?error=unauthorized");
        } else {
            header("Location: ../index.php");
        }
        exit();
    }
}

// ============================================
// Validation Functions
// ============================================

// Validate age (must be 18 or older)
function validateAge($date_of_birth) {
    $birth_date = new DateTime($date_of_birth);
    $today = new DateTime();
    $age = $today->diff($birth_date)->y;
    
    if ($age < MIN_LOAN_AGE) {
        return [
            'valid' => false,
            'message' => "Applicant must be at least " . MIN_LOAN_AGE . " years old. Current age: $age years."
        ];
    }
    
    return ['valid' => true, 'age' => $age];
}

// Validate date (no backdating allowed)
function validateDate($date, $field_name = 'Date') {
    $input_date = new DateTime($date);
    $today = new DateTime();
    $today->setTime(0, 0, 0);
    $input_date->setTime(0, 0, 0);
    
    if ($input_date < $today) {
        return [
            'valid' => false,
            'message' => "$field_name cannot be in the past. Please select today's date or a future date."
        ];
    }
    
    return ['valid' => true];
}

// Validate application date for customer applications (backdating allowed)
function validateCustomerApplicationDate($date, $field_name = 'Application date') {
    // Check if the date is valid and not too far in the past or future
    try {
        $input_date = new DateTime($date);
        $today = new DateTime();
        $today->setTime(0, 0, 0);
        $input_date->setTime(0, 0, 0);
        
        // Allow dates up to 8 years in the past
        $min_date = clone $today;
        $min_date->modify('-8 years');
        
        // Allow dates up to 1 year in the future
        $max_date = clone $today;
        $max_date->modify('+1 year');
        
        if ($input_date < $min_date) {
            return [
                'valid' => false,
                'message' => "$field_name cannot be more than 8 years in the past. Please select a date within the last 8 years."
            ];
        }
        
        if ($input_date > $max_date) {
            return [
                'valid' => false,
                'message' => "$field_name cannot be more than 1 year in the future. Please select a more reasonable date."
            ];
        }
        
        return ['valid' => true];
        
    } catch (Exception $e) {
        return [
            'valid' => false,
            'message' => "$field_name is not a valid date format."
        ];
    }
}

// Validate loan payment date (backdating allowed with reasonable limits)
function validateLoanPaymentDate($date, $field_name = 'Payment date') {
    $input_date = new DateTime($date);
    $today = new DateTime();
    $today->setTime(0, 0, 0);
    $input_date->setTime(0, 0, 0);
    
    // Don't allow future dates
    if ($input_date > $today) {
        return [
            'valid' => false,
            'message' => "$field_name cannot be in the future. Please select today's date or a past date."
        ];
    }
    
    // Allow dates up to 8 years in the past
    $min_allowed_date = new DateTime();
    $min_allowed_date->modify('-8 years');
    if ($input_date < $min_allowed_date) {
        return [
            'valid' => false,
            'message' => "$field_name cannot be more than 8 years in the past. Please select a more recent date."
        ];
    }
    
    return ['valid' => true];
}

// Validate application date (must be today or future)
function validateApplicationDate($date) {
    return validateDate($date, 'Application date');
}

// Validate National ID format: C + G + YY + 6 alphanumeric + 3 letters = 13 characters total
// C = First character (always 'C')
// G = Gender (M for Male, F for Female)
// YY = Last 2 digits of birth year
// Middle = 6 alphanumeric characters (positions 4-9, mostly numbers)
// Last = 3 letters (positions 10-12)
function validateNationalId($national_id, $gender, $date_of_birth) {
    // NIN is completely optional - allow any format or empty
    if (empty($national_id)) {
        return ['valid' => true];
    }
    
    // Accept any non-empty NIN without structural validation
    // Users can fill in any format they prefer
    return ['valid' => true];
}

// Sanitize input data
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Validate phone number (basic validation)
function validatePhone($phone) {
    // Remove any non-digit characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    // Check if it's between 9-15 digits
    return strlen($phone) >= 9 && strlen($phone) <= 15;
}

// Validate loan amount
function validateLoanAmount($amount) {
    $amount = floatval($amount);
    if ($amount <= 0) {
        return ['valid' => false, 'message' => 'Loan amount must be greater than zero.'];
    }
    if ($amount < 1000) {
        return ['valid' => false, 'message' => 'Minimum loan amount is UGX 1,000.'];
    }
    if ($amount > 100000000) {
        return ['valid' => false, 'message' => 'Maximum loan amount is UGX 100,000,000.'];
    }
    return ['valid' => true, 'amount' => $amount];
}

// ============================================
// User Management Functions
// ============================================

// Get user by ID
function getUserById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get user by email
function getUserByEmail($email) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Encryption helpers for storing a reversible officer-visible password
function getEncryptionKey() {
    // Use environment variable if set, otherwise a default key (must be 32 bytes for AES-256)
    $key = getenv('ENCRYPTION_KEY') ?: null;
    if (!$key) {
        // Default key for local dev; recommend setting ENCRYPTION_KEY in production
        $key = substr(hash('sha256', APP_NAME . '_default_key'), 0, 32);
    }
    return $key;
}

function encryptForAdmin($plaintext) {
    if (empty($plaintext)) return null;
    $key = getEncryptionKey();
    $iv = openssl_random_pseudo_bytes(16);
    $cipher = openssl_encrypt($plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    if ($cipher === false) return null;
    return base64_encode($iv . $cipher);
}

function decryptForAdmin($b64) {
    if (empty($b64)) return null;
    $raw = base64_decode($b64);
    if ($raw === false || strlen($raw) < 16) return null;
    $iv = substr($raw, 0, 16);
    $cipher = substr($raw, 16);
    $key = getEncryptionKey();
    $plain = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return $plain === false ? null : $plain;
}

// Check if a table exists in the current database
function tableExists($tableName) {
    global $pdo;
    try {
        // Use information_schema lookup which supports prepared statements reliably
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
        $stmt->execute([$tableName]);
        return (bool)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('tableExists check failed for ' . $tableName . ': ' . $e->getMessage());
        return false;
    }
}

/**
 * Fetch loans that still have an outstanding balance so payment dropdowns only show collectible loans.
 *
 * @param int      $limit       Maximum number of loans to return.
 * @param int|null $officer_id  If provided, restrict results to loans owned by this officer.
 * @param array    $statuses    Allowed loan status values (case-insensitive).
 *
 * @return array
 */
function getLoansWithOutstandingBalance($limit = 50, $officer_id = null, array $statuses = ['pending','active','overdue']) {
    global $pdo;
    if (!isset($pdo)) {
        return [];
    }
    $limit = max(1, (int)$limit);
    $status_placeholders = implode(',', array_fill(0, count($statuses), '?'));
    if (!is_null($officer_id)) {
        // Show all officer's own and granted-access loans with remaining balance > 0, regardless of status
        $sql = "
            SELECT DISTINCT l.*, c.customer_name,
                CASE 
                    WHEN ls.remaining_balance IS NOT NULL THEN ls.remaining_balance
                    WHEN lp.total_paid IS NOT NULL THEN GREATEST(l.loan_amount - lp.total_paid, 0)
                    ELSE l.loan_amount
                END AS remaining_balance
            FROM loans l
            LEFT JOIN customers c ON l.customer_id = c.customer_id
            LEFT JOIN (
                SELECT loan_id, SUM(payment_amount) AS total_paid
                FROM loan_payments
                WHERE NOT (principal_amount = 0 AND interest_amount = 0)
                GROUP BY loan_id
            ) lp ON lp.loan_id = l.loan_id
            LEFT JOIN (
                SELECT loan_id, SUM(total_amount - paid_amount) AS remaining_balance
                FROM loan_schedule
                GROUP BY loan_id
            ) ls ON ls.loan_id = l.loan_id
            WHERE (
                l.officer_id = ?
                OR l.loan_id IN (SELECT loan_id FROM officer_loan_access WHERE officer_id = ?)
            )
              AND l.status IN ('pending','approved','disbursed','active','overdue','defaulted')
            ORDER BY remaining_balance DESC, l.loan_id DESC
            LIMIT ?
        ";
        $params = [$officer_id, $officer_id, $limit];
    } else {
        $sql = "
            SELECT l.*, c.customer_name,
                   COALESCE(ls.remaining_balance, GREATEST(l.loan_amount - COALESCE(lp.total_paid, 0), 0)) AS remaining_balance
            FROM loans l
            LEFT JOIN customers c ON l.customer_id = c.customer_id
            LEFT JOIN (
                SELECT loan_id, SUM(payment_amount) AS total_paid
                FROM loan_payments
                WHERE NOT (principal_amount = 0 AND interest_amount = 0)
                GROUP BY loan_id
            ) lp ON lp.loan_id = l.loan_id
            LEFT JOIN (
                SELECT loan_id, SUM(total_amount - paid_amount) AS remaining_balance
                FROM loan_schedule
                GROUP BY loan_id
            ) ls ON ls.loan_id = l.loan_id
            WHERE COALESCE(ls.remaining_balance, GREATEST(l.loan_amount - COALESCE(lp.total_paid, 0), 0)) > 0.009
            ORDER BY remaining_balance DESC, l.loan_id DESC
            LIMIT ?
        ";
        $params = [$limit];
    }
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('getLoansWithOutstandingBalance failed: ' . $e->getMessage());
        return [];
    }
}

// Register new user
function registerUser($username, $email, $phone, $password, $user_type = 'customer') {
    global $pdo;
    
    // Check if database connection exists
    if (!isset($pdo)) {
        return ['success' => false, 'message' => 'Database connection not available. Please check your configuration.'];
    }
    
    try {
        // Check if users table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
        if ($stmt->rowCount() == 0) {
            return ['success' => false, 'message' => 'Database tables not found. Please import the database schema first. See loans_db_localhost.sql'];
        }
        
        // Check if email or phone already exists
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? OR phone = ?");
        $stmt->execute([$email, $phone]);
        if ($stmt->rowCount() > 0) {
            return ['success' => false, 'message' => 'Email or phone number already registered.'];
        }
        
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        
        // Insert user
        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, phone, password, user_type)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$username, $email, $phone, $hashed_password, $user_type])) {
            $user_id = $pdo->lastInsertId();
            
            // Try to send notification (don't fail if this fails)
            try {
                sendNotification($user_id, 'Welcome to ' . APP_NAME, 'Thank you for registering with ' . APP_NAME . '.');
            } catch (Exception $e) {
                // Notification failure shouldn't stop registration
                error_log("Notification error: " . $e->getMessage());
            }
            
            return ['success' => true, 'user_id' => $user_id];
        }
        
        return ['success' => false, 'message' => 'Registration failed. Please try again.'];
    } catch (PDOException $e) {
        error_log("Registration error: " . $e->getMessage());
        
        // Provide more helpful error messages
        $error_code = $e->getCode();
        if ($error_code == '42S02') {
            return ['success' => false, 'message' => 'Database table "users" not found. Please import the database schema (loans_db_localhost.sql) first.'];
        } elseif ($error_code == '42000') {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage() . '. Please check your database configuration.'];
        } else {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
}

// ============================================
// Customer Management Functions
// ============================================

// Create customer profile
function createCustomer($user_id, $customer_name, $national_id, $date_of_birth, $gender, $phone, $email, $address, $occupation, $employer, $monthly_income, $security = null, $next_of_kin_name = null, $next_of_kin_phone = null, $next_of_kin_relationship = null, $next_of_kin_address = null, $officer_id = null) {
    global $pdo;
    
    try {
        // Validate age
        $age_validation = validateAge($date_of_birth);
        if (!$age_validation['valid']) {
            return ['success' => false, 'message' => $age_validation['message']];
        }
        
        // Check if national ID already exists
        if (!empty($national_id)) {
            $stmt = $pdo->prepare("SELECT customer_id FROM customers WHERE national_id = ?");
            $stmt->execute([$national_id]);
            if ($stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'National ID already registered.'];
            }
        }
        
        // Check if security column exists, if not, don't include it
        $columns = "user_id, customer_name, national_id, date_of_birth, gender, phone, email, address, occupation, employer, monthly_income, officer_id";
        $values = "?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?";
        $params = [$user_id, $customer_name, $national_id, $date_of_birth, $gender, $phone, $email, $address, $occupation, $employer, $monthly_income, $officer_id];
        
        // Check if security column exists
        try {
            $check_stmt = $pdo->query("SHOW COLUMNS FROM customers LIKE 'security'");
            if ($check_stmt->rowCount() > 0) {
                $columns .= ", security";
                $values .= ", ?";
                $params[] = $security;
            }
        } catch (PDOException $e) {
            // Column doesn't exist, continue without it
        }
        
        // Check if next_of_kin columns exist
        try {
            $check_stmt = $pdo->query("SHOW COLUMNS FROM customers LIKE 'next_of_kin_name'");
            if ($check_stmt->rowCount() > 0 && !empty($next_of_kin_name)) {
                $columns .= ", next_of_kin_name, next_of_kin_phone, next_of_kin_relationship, next_of_kin_address";
                $values .= ", ?, ?, ?, ?";
                $params[] = $next_of_kin_name;
                $params[] = $next_of_kin_phone;
                $params[] = $next_of_kin_relationship;
                $params[] = $next_of_kin_address;
            }
        } catch (PDOException $e) {
            // Columns don't exist, continue without them
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO customers ($columns)
            VALUES ($values)
        ");
        
        if ($stmt->execute($params)) {
            $customer_id = $pdo->lastInsertId();
            
            // Notify all admins when a new customer is added
            try {
                $admin_stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_type = 'admin' AND is_active = 1");
                $admin_stmt->execute();
                $admins = $admin_stmt->fetchAll(PDO::FETCH_COLUMN);
                
                foreach ($admins as $admin_id) {
                    sendNotification(
                        $admin_id,
                        'New Customer Added',
                        "A new customer '$customer_name' has been added to the system. Customer ID: #$customer_id",
                        'system',
                        null // sender_id - system notification
                    );
                }
            } catch (PDOException $e) {
                error_log("Failed to send customer notification: " . $e->getMessage());
            }
            
            return ['success' => true, 'customer_id' => $customer_id];
        }
        
        return ['success' => false, 'message' => 'Failed to create customer profile.'];
    } catch (PDOException $e) {
        error_log("Create customer error: " . $e->getMessage());
        
        // Provide more helpful error messages
        $error_code = $e->getCode();
        $error_message = $e->getMessage();
        
        if ($error_code == '42S02') {
            return ['success' => false, 'message' => 'Database table "customers" not found. Please import the database schema (loans_db_localhost.sql) first.'];
        } elseif (strpos($error_message, 'Column') !== false && strpos($error_message, "doesn't exist") !== false) {
            return ['success' => false, 'message' => 'Database table structure is incomplete. Please check your database schema.'];
        } elseif (strpos($error_message, 'Duplicate entry') !== false) {
            if (strpos($error_message, 'phone') !== false) {
                return ['success' => false, 'message' => 'A customer with this phone number already exists.'];
            } elseif (strpos($error_message, 'national_id') !== false) {
                return ['success' => false, 'message' => 'A customer with this National ID already exists.'];
            }
            return ['success' => false, 'message' => 'Duplicate entry detected. This customer may already exist.'];
        } elseif ($error_code == '42000' || $error_code == 'HY000') {
            return ['success' => false, 'message' => 'Database error: ' . $error_message . '. Please check your database configuration.'];
        } else {
            // In development, show more details; in production, show generic message
            if (getenv('APP_ENV') !== 'production') {
                return ['success' => false, 'message' => 'Database error: ' . $error_message . ' (Code: ' . $error_code . ')'];
            }
            return ['success' => false, 'message' => 'Database error occurred. Please contact the administrator.'];
        }
    }
}

// Get customer by ID
function getCustomerById($customer_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get customer by user ID
function getCustomerByUserId($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all customers
function getAllCustomers($limit = null) {
    global $pdo;
    $sql = "SELECT c.*, u.email as user_email, u.is_active 
            FROM customers c 
            LEFT JOIN users u ON c.user_id = u.user_id 
            ORDER BY c.created_at DESC";
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ============================================
// Loan Management Functions
// ============================================

// Create loan application
function createLoanApplication($customer_id, $loan_amount, $interest_rate, $loan_term_months, $purpose, $application_date) {
    global $pdo;
    
    try {
        // Validate loan amount
        $amount_validation = validateLoanAmount($loan_amount);
        if (!$amount_validation['valid']) {
            return ['success' => false, 'message' => $amount_validation['message']];
        }
        
        // Validate application date (no backdating)
        $date_validation = validateApplicationDate($application_date);
        if (!$date_validation['valid']) {
            return ['success' => false, 'message' => $date_validation['message']];
        }
        
        // Validate customer age
        $customer = getCustomerById($customer_id);
        if (!$customer) {
            return ['success' => false, 'message' => 'Customer not found.'];
        }
        
        $age_validation = validateAge($customer['date_of_birth']);
        if (!$age_validation['valid']) {
            return ['success' => false, 'message' => $age_validation['message']];
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO loans (customer_id, loan_amount, interest_rate, loan_term_months, purpose, application_date, status)
            VALUES (?, ?, ?, ?, ?, ?, 'pending')
        ");
        
        if ($stmt->execute([$customer_id, $amount_validation['amount'], $interest_rate, $loan_term_months, $purpose, $application_date])) {
            $loan_id = $pdo->lastInsertId();
            
            // Generate loan schedule
            generateLoanSchedule($loan_id, $amount_validation['amount'], $interest_rate, $loan_term_months, $application_date);
            
            // Send notification
            if ($customer['user_id']) {
                sendNotification($customer['user_id'], 'Loan Application Submitted', "Your loan application #$loan_id has been submitted and is pending review.");
            }
            
            return ['success' => true, 'loan_id' => $loan_id];
        }
        
        return ['success' => false, 'message' => 'Failed to create loan application.'];
    } catch (PDOException $e) {
        error_log("Create loan error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error occurred.'];
    }
}

// Generate loan payment schedule
// Uses simple interest: Interest = Principal * (Rate/100) * (Months/12)
// Total Payback = Principal + Interest
// Monthly Payment = Total Payback / Months
function generateLoanSchedule($loan_id, $loan_amount, $interest_rate, $loan_term, $start_date, $term_type = 'months') {
    global $pdo;
    
    try {
        // Calculate total interest: Interest = (rate/100) * principal * loan_term
        if ($term_type === 'weeks') {
            // Calculate total interest: (rate/100) * principal * loan_term_weeks
            $total_interest = ($interest_rate / 100) * $loan_amount * $loan_term;
            $total_payback = $loan_amount + $total_interest;
            $payment_per_period = $total_payback / $loan_term;
            
            // Calculate principal and interest per week
            $principal_per_period = $loan_amount / $loan_term;
            $interest_per_period = $total_interest / $loan_term;
            
            $start = new DateTime($start_date);
            
            for ($i = 1; $i <= $loan_term; $i++) {
                $due_date = clone $start;
                $due_date->modify("+" . ($i * 7) . " days"); // 7 days per week
                
                // For the last payment, adjust to ensure exact total
                if ($i == $loan_term) {
                    $remaining_principal = $loan_amount - ($principal_per_period * ($loan_term - 1));
                    $remaining_interest = $total_interest - ($interest_per_period * ($loan_term - 1));
                    $principal_amount = $remaining_principal;
                    $interest_amount = $remaining_interest;
                    $payment_amount = $principal_amount + $interest_amount;
                } else {
                    $principal_amount = $principal_per_period;
                    $interest_amount = $interest_per_period;
                    $payment_amount = $payment_per_period;
                }
                
                $stmt = $pdo->prepare("
                    INSERT INTO loan_schedule (loan_id, installment_number, due_date, principal_amount, interest_amount, total_amount)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $loan_id,
                    $i,
                    $due_date->format('Y-m-d'),
                    round($principal_amount, 2),
                    round($interest_amount, 2),
                    round($payment_amount, 2)
                ]);
            }
        } else {
            // Months: default behavior
            // Calculate total interest: (rate/100) * principal * loan_term_months
            $total_interest = ($interest_rate / 100) * $loan_amount * $loan_term;
            $total_payback = $loan_amount + $total_interest;
            $monthly_payment = $total_payback / $loan_term;
            
            // Calculate principal and interest per month
            $principal_per_month = $loan_amount / $loan_term;
            $interest_per_month = $total_interest / $loan_term;
            
            $start = new DateTime($start_date);
            
            for ($i = 1; $i <= $loan_term; $i++) {
                $due_date = clone $start;
                $due_date->modify("+$i months");
                
                // For the last payment, adjust to ensure exact total
                if ($i == $loan_term) {
                    $remaining_principal = $loan_amount - ($principal_per_month * ($loan_term - 1));
                    $remaining_interest = $total_interest - ($interest_per_month * ($loan_term - 1));
                    $principal_amount = $remaining_principal;
                    $interest_amount = $remaining_interest;
                    $payment_amount = $principal_amount + $interest_amount;
                } else {
                    $principal_amount = $principal_per_month;
                    $interest_amount = $interest_per_month;
                    $payment_amount = $monthly_payment;
                }
                
                $stmt = $pdo->prepare("
                    INSERT INTO loan_schedule (loan_id, installment_number, due_date, principal_amount, interest_amount, total_amount)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $loan_id,
                    $i,
                    $due_date->format('Y-m-d'),
                    round($principal_amount, 2),
                    round($interest_amount, 2),
                    round($payment_amount, 2)
                ]);
            }
        }
        
        return true;
    } catch (PDOException $e) {
        error_log("Generate schedule error: " . $e->getMessage());
        return false;
    }
}

// Get loan by ID
function getLoanById($loan_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT l.*, c.customer_name, c.phone, c.email, c.national_id,
               u.username as officer_name
        FROM loans l
        LEFT JOIN customers c ON l.customer_id = c.customer_id
        LEFT JOIN users u ON l.officer_id = u.user_id
        WHERE l.loan_id = ?
    ");
    $stmt->execute([$loan_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all loans
function getAllLoans($status = null, $officer_id = null, $limit = null) {
    global $pdo;
    
    $sql = "SELECT l.*, c.customer_name, c.phone, u.username as officer_name
            FROM loans l
            JOIN customers c ON l.customer_id = c.customer_id
            LEFT JOIN users u ON l.officer_id = u.user_id
            WHERE 1=1";
    
    $params = [];
    
    if ($status) {
        $sql .= " AND l.status = ?";
        $params[] = $status;
    }
    
    if ($officer_id) {
        $sql .= " AND l.officer_id = ?";
        $params[] = $officer_id;
    }
    
    $sql .= " ORDER BY l.created_at DESC";
    
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Approve loan
function approveLoan($loan_id, $officer_id, $approval_date = null) {
    global $pdo;
    
    try {
        if (!$approval_date) {
            $approval_date = date('Y-m-d');
        }
        
        // Validate approval date (no backdating)
        $date_validation = validateDate($approval_date, 'Approval date');
        if (!$date_validation['valid']) {
            return ['success' => false, 'message' => $date_validation['message']];
        }
        
        $stmt = $pdo->prepare("
            UPDATE loans 
            SET status = 'approved', 
                officer_id = ?, 
                approval_date = ?
            WHERE loan_id = ? AND status = 'pending'
        ");
        
        if ($stmt->execute([$officer_id, $approval_date, $loan_id])) {
            $loan = getLoanById($loan_id);
            if ($loan && $loan['customer_id']) {
                $customer = getCustomerById($loan['customer_id']);
                if ($customer && $customer['user_id']) {
                    sendNotification($customer['user_id'], 'Loan Approved', "Your loan application #$loan_id has been approved.");
                }
            }
            // Ensure form_fees table exists and create a form fee record for this approved loan
            try {
                $pdo->exec("CREATE TABLE IF NOT EXISTS form_fees (
                    fee_id INT NOT NULL AUTO_INCREMENT,
                    loan_id INT NOT NULL,
                    amount DECIMAL(12,2) NOT NULL,
                    is_collected TINYINT(1) DEFAULT 0,
                    collected_at DATETIME DEFAULT NULL,
                    collected_by INT DEFAULT NULL,
                    payment_id INT DEFAULT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (fee_id),
                    KEY (loan_id),
                    CONSTRAINT fk_formfee_loan FOREIGN KEY (loan_id) REFERENCES loans(loan_id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            } catch (PDOException $e) {
                // ignore creation errors
            }

            try {
                // Determine fee amount based on loan amount
                $loan_amount = floatval($loan['loan_amount'] ?? 0);
                $fee_amount = ($loan_amount <= 500000) ? 10000.00 : 20000.00;

                // Insert a form fee record (uncollected)
                $stmt_fee = $pdo->prepare("INSERT INTO form_fees (loan_id, amount, is_collected) VALUES (?, ?, 0)");
                $stmt_fee->execute([$loan_id, $fee_amount]);

                // Notify customer about the form fee requirement
                if ($customer && $customer['user_id']) {
                    sendNotification($customer['user_id'], 'Form Fee Due', "A form processing fee of " . formatCurrency($fee_amount, true) . " is required for your approved loan #$loan_id. Please pay this fee to complete the process.");
                }
            } catch (PDOException $e) {
                error_log('Form fee insert error: ' . $e->getMessage());
            }
            return ['success' => true];
        }
        
        return ['success' => false, 'message' => 'Failed to approve loan.'];
    } catch (PDOException $e) {
        error_log("Approve loan error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error occurred.'];
    }
}

// Disburse loan (activate loan - change from approved to active)
function disburseLoan($loan_id, $officer_id, $disbursement_date = null) {
    global $pdo;
    
    try {
        if (!$disbursement_date) {
            $disbursement_date = date('Y-m-d');
        }
        
        // Validate disbursement date (no backdating)
        $date_validation = validateDate($disbursement_date, 'Disbursement date');
        if (!$date_validation['valid']) {
            return ['success' => false, 'message' => $date_validation['message']];
        }
        
        // Check if loan exists and is approved
        $loan = getLoanById($loan_id);
        if (!$loan) {
            return ['success' => false, 'message' => 'Loan not found.'];
        }
        
        if ($loan['status'] !== 'approved') {
            return ['success' => false, 'message' => 'Loan must be approved before disbursement. Current status: ' . $loan['status']];
        }
        
        $stmt = $pdo->prepare("
            UPDATE loans 
            SET status = 'active', 
                disbursement_date = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE loan_id = ? AND status = 'approved'
        ");
        
        if ($stmt->execute([$disbursement_date, $loan_id])) {
            // Send notification to customer
            if ($loan['customer_id']) {
                $customer = getCustomerById($loan['customer_id']);
                if ($customer && $customer['user_id']) {
                    sendNotification($customer['user_id'], 'Loan Disbursed', "Your loan #$loan_id has been disbursed and is now active. Amount: " . formatCurrency($loan['loan_amount'], true));
                }
            }
            
            // Log audit
            logAudit($officer_id, 'Disburse Loan', 'loans', $loan_id, null, ['disbursement_date' => $disbursement_date]);
            
            return ['success' => true, 'message' => 'Loan disbursed successfully.'];
        }
        
        return ['success' => false, 'message' => 'Failed to disburse loan.'];
    } catch (PDOException $e) {
        error_log("Disburse loan error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error occurred.'];
    }
}

// Reject loan
function rejectLoan($loan_id, $officer_id, $rejection_reason) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            UPDATE loans 
            SET status = 'rejected', 
                officer_id = ?, 
                rejection_reason = ?
            WHERE loan_id = ? AND status = 'pending'
        ");
        $success = $stmt->execute([$officer_id, $rejection_reason, $loan_id]);
        if ($success) {
            // Set all loan_schedule balances to 0 for this loan
            $stmt2 = $pdo->prepare("UPDATE loan_schedule SET paid_amount = total_amount, status = 'paid' WHERE loan_id = ? AND status != 'paid'");
            $stmt2->execute([$loan_id]);

            $loan = getLoanById($loan_id);
            if ($loan && $loan['customer_id']) {
                $customer = getCustomerById($loan['customer_id']);
                if ($customer && $customer['user_id']) {
                    sendNotification($customer['user_id'], 'Loan Rejected', "Your loan application #$loan_id has been rejected. Reason: $rejection_reason");
                }
            }
            return ['success' => true];
        }
        return ['success' => false, 'message' => 'Failed to reject loan.'];
    } catch (PDOException $e) {
        error_log("Reject loan error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error occurred.'];
    }
}

// ============================================
// Payment Management Functions
// ============================================

function recordLoanPayment($loan_id, $payment_amount, $payment_date, $payment_method = 'cash', $transaction_reference = null, $received_by = null, $notes = null) {
    global $pdo;
    
    try {
        $date_validation = validateLoanPaymentDate($payment_date, 'Payment date');
        if (!$date_validation['valid']) {
            return ['success' => false, 'message' => $date_validation['message']];
        }
        
        $loan = getLoanById($loan_id);
        $debug_status = strtolower($loan['status'] ?? '');
        error_log("recordLoanPayment: loan_id=$loan_id, status='$debug_status'");
        if (!$loan) {
            return ['success' => false, 'message' => "Loan not found. (Debug: loan_id=$loan_id, status='$debug_status')"];
        }
        
        // If this payment is a form fee (notes contain 'form' or payment_method == 'form_fee'),
        // record it as an independent payment and associate with the form_fees table without
        // applying it to the loan schedule/principal.
        if ((!empty($notes) && stripos($notes, 'form') !== false) || $payment_method === 'form_fee') {
            // Check if form fee record exists; if not, create it
            try {
                $stmt_check = $pdo->prepare("SELECT fee_id, is_collected FROM form_fees WHERE loan_id = ? LIMIT 1");
                $stmt_check->execute([$loan_id]);
                $fee_check = $stmt_check->fetch(PDO::FETCH_ASSOC);
                
                if (!$fee_check) {
                    // No form fee record exists, create one based on loan amount
                    $loan_amount = floatval($loan['loan_amount'] ?? 0);
                    $default_fee = ($loan_amount <= 500000) ? 10000.00 : 20000.00;
                    
                    $stmt_create = $pdo->prepare("INSERT INTO form_fees (loan_id, amount, is_collected) VALUES (?, ?, 0)");
                    $stmt_create->execute([$loan_id, $default_fee]);
                    $fee_check = ['fee_id' => $pdo->lastInsertId(), 'is_collected' => 0];
                } elseif ($fee_check && $fee_check['is_collected']) {
                    return ['success' => false, 'message' => 'Form fee for this loan has already been collected.'];
                }
            } catch (Exception $e) {
                error_log("Form fee check/create error: " . $e->getMessage());
                return ['success' => false, 'message' => 'Error processing form fee.'];
            }

            // Insert a payment record but do not allocate to schedule
            $stmtIns = $pdo->prepare("INSERT INTO loan_payments (loan_id, payment_amount, principal_amount, interest_amount, payment_date, payment_method, transaction_reference, received_by, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtIns->execute([
                $loan_id,
                $payment_amount,
                0,
                0,
                $payment_date,
                $payment_method,
                $transaction_reference,
                $received_by,
                $notes
            ]);
            $payment_id = $pdo->lastInsertId();

            // Associate with form fee and mark collected
            try {
                if (!empty($fee_check['fee_id'])) {
                    $stmt_up = $pdo->prepare("UPDATE form_fees SET is_collected = 1, collected_at = ?, collected_by = ?, payment_id = ? WHERE fee_id = ?");
                    $stmt_up->execute([date('Y-m-d H:i:s'), $received_by, $payment_id, $fee_check['fee_id']]);

                    // Notify admins about collected form fee
                    try {
                        $admin_stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_type = 'admin' AND is_active = 1");
                        $admin_stmt->execute();
                        $admins = $admin_stmt->fetchAll(PDO::FETCH_COLUMN);
                        foreach ($admins as $admin_id) {
                            sendNotification($admin_id, 'Form Fee Collected', "Form fee of " . formatCurrency($payment_amount, true) . " collected for Loan #$loan_id.", 'system');
                        }
                    } catch (PDOException $e) {
                        // ignore notification errors
                    }
                }
            } catch (Exception $e) {
                error_log("Form fee update error: " . $e->getMessage());
            }

            return ['success' => true, 'payment_id' => $payment_id];
        }
        
        // Additional protection: if there is an unpaid form fee for this loan and the payment
        // appears to be the form fee (either notes contain 'form', payment_method == 'form_fee',
        // or the payment amount matches the unpaid fee amount), record it as an independent
        // form fee payment and return early. This prevents accidental application of the
        // form fee to the loan schedule.
        try {
            $stmt_fee_unpaid = $pdo->prepare("SELECT fee_id, amount, is_collected FROM form_fees WHERE loan_id = ? AND is_collected = 0 ORDER BY created_at LIMIT 1");
            $stmt_fee_unpaid->execute([$loan_id]);
            $unpaid_fee = $stmt_fee_unpaid->fetch(PDO::FETCH_ASSOC);
            if ($unpaid_fee) {
                $is_form_by_amount = (abs(floatval($payment_amount) - floatval($unpaid_fee['amount'])) < 1.00);
                $is_form_by_notes = (!empty($notes) && stripos($notes, 'form') !== false);
                $is_form_by_method = ($payment_method === 'form_fee');

                if ($is_form_by_amount || $is_form_by_notes || $is_form_by_method) {
                    // Insert payment as independent form fee (no allocation to schedule)
                    $stmtIns = $pdo->prepare("INSERT INTO loan_payments (loan_id, payment_amount, principal_amount, interest_amount, payment_date, payment_method, transaction_reference, received_by, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmtIns->execute([
                        $loan_id,
                        $payment_amount,
                        0,
                        0,
                        $payment_date,
                        $payment_method,
                        $transaction_reference,
                        $received_by,
                        $notes
                    ]);
                    $payment_id = $pdo->lastInsertId();

                    // Mark the form fee as collected and associate
                    try {
                        $stmt_up = $pdo->prepare("UPDATE form_fees SET is_collected = 1, collected_at = ?, collected_by = ?, payment_id = ? WHERE fee_id = ?");
                        $stmt_up->execute([date('Y-m-d H:i:s'), $received_by, $payment_id, $unpaid_fee['fee_id']]);
                    } catch (Exception $e) {
                        error_log("Form fee update error (early match): " . $e->getMessage());
                    }

                    // Notify admins
                    try {
                        $admin_stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_type = 'admin' AND is_active = 1");
                        $admin_stmt->execute();
                        $admins = $admin_stmt->fetchAll(PDO::FETCH_COLUMN);
                        foreach ($admins as $admin_id) {
                            sendNotification($admin_id, 'Form Fee Collected', "Form fee of " . formatCurrency($payment_amount, true) . " collected for Loan #$loan_id.", 'system');
                        }
                    } catch (PDOException $e) {
                        // ignore notification errors
                    }

                    return ['success' => true, 'payment_id' => $payment_id];
                }
            }
        } catch (Exception $e) {
            // if fee lookup fails, continue to normal schedule processing
            error_log("Form fee lookup error: " . $e->getMessage());
        }

        $stmt = $pdo->prepare("\n            SELECT * FROM loan_schedule \n            WHERE loan_id = ? AND status IN ('pending', 'overdue', 'partial')\n            ORDER BY due_date ASC\n        ");
        $stmt->execute([$loan_id]);
        $installments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($installments)) {
            // No pending installments, but allow payment as advance/overpayment if balance > 0
            // Get current loan balance
            $loan = getLoanById($loan_id);
            $sched = getLoanNextExpectedAndRemaining($loan_id);
            $remaining_balance = $sched['remaining_balance'] ?? 0;
            if ($remaining_balance <= 0) {
                return ['success' => false, 'message' => 'Loan is already fully paid.'];
            }
            // Record as overpayment/advance
            $col_check = $pdo->query("SHOW COLUMNS FROM loan_payments LIKE 'overpayment'")->fetch();
            if ($col_check) {
                $stmt = $pdo->prepare("
                    INSERT INTO loan_payments (loan_id, payment_amount, principal_amount, interest_amount, payment_date, payment_method, transaction_reference, received_by, notes, overpayment)
                    VALUES (?, ?, 0, 0, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $loan_id,
                    $payment_amount,
                    $payment_date,
                    $payment_method,
                    $transaction_reference,
                    $received_by,
                    $notes ? $notes . ' | Advance/Overpayment' : 'Advance/Overpayment',
                    $payment_amount
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO loan_payments (loan_id, payment_amount, principal_amount, interest_amount, payment_date, payment_method, transaction_reference, received_by, notes)
                    VALUES (?, ?, 0, 0, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $loan_id,
                    $payment_amount,
                    $payment_date,
                    $payment_method,
                    $transaction_reference,
                    $received_by,
                    $notes ? $notes . ' | Advance/Overpayment' : 'Advance/Overpayment'
                ]);
            }
            return ['success' => true, 'message' => 'Payment recorded as advance/overpayment.'];
        }
        
        $remaining_payment = $payment_amount;
        $total_principal = 0;
        $total_interest = 0;
        $overpayment = 0;
        
        foreach ($installments as $installment) {
            if ($remaining_payment <= 0) break;
            
            $outstanding = $installment['total_amount'] - $installment['paid_amount'];
            $payment_for_installment = min($remaining_payment, $outstanding);
            
            $new_paid_amount = $installment['paid_amount'] + $payment_for_installment;
            $new_status = ($new_paid_amount >= $installment['total_amount']) ? 'paid' : 'partial';
            
            $stmt = $pdo->prepare("
                UPDATE loan_schedule 
                SET paid_amount = ?, 
                    status = ?,
                    paid_date = CASE WHEN ? = 'paid' THEN ? ELSE paid_date END
                WHERE schedule_id = ?
            ");
            $stmt->execute([$new_paid_amount, $new_status, $new_status, $payment_date, $installment['schedule_id']]);
            
            $principal_portion = ($payment_for_installment / $installment['total_amount']) * $installment['principal_amount'];
            $interest_portion = ($payment_for_installment / $installment['total_amount']) * $installment['interest_amount'];
            
            $total_principal += round($principal_portion, 2);
            $total_interest += round($interest_portion, 2);
            
            $remaining_payment -= $payment_for_installment;
        }
        
        // Track overpayment if any
        if ($remaining_payment > 0) {
            $overpayment = $remaining_payment;
            // Store overpayment in a separate field or table
            // For now, we'll add it to the notes
            if ($notes) {
                $notes .= " | Overpayment: " . formatCurrency($overpayment);
            } else {
                $notes = "Overpayment: " . formatCurrency($overpayment);
            }
        }
        
        // Check if loan_payments table has overpayment column
        $col_check = $pdo->query("SHOW COLUMNS FROM loan_payments LIKE 'overpayment'")->fetch();
        
        if ($col_check) {
            $stmt = $pdo->prepare("
                INSERT INTO loan_payments (loan_id, payment_amount, principal_amount, interest_amount, payment_date, payment_method, transaction_reference, received_by, notes, overpayment)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $loan_id,
                $payment_amount,
                $total_principal,
                $total_interest,
                $payment_date,
                $payment_method,
                $transaction_reference,
                $received_by,
                $notes,
                $overpayment
            ]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO loan_payments (loan_id, payment_amount, principal_amount, interest_amount, payment_date, payment_method, transaction_reference, received_by, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $loan_id,
                $payment_amount,
                $total_principal,
                $total_interest,
                $payment_date,
                $payment_method,
                $transaction_reference,
                $received_by,
                $notes
            ]);
        }
        // Associate payment with any outstanding form fee if it appears to be a form fee payment
        try {
            $payment_id = $pdo->lastInsertId();
            $stmt_fee_unpaid = $pdo->prepare("SELECT fee_id, amount FROM form_fees WHERE loan_id = ? AND is_collected = 0 ORDER BY created_at LIMIT 1");
            $stmt_fee_unpaid->execute([$loan_id]);
            $fee = $stmt_fee_unpaid->fetch(PDO::FETCH_ASSOC);
            if ($fee) {
                $matched = false;
                if (!empty($notes) && stripos($notes, 'form') !== false) {
                    $matched = true;
                } else {
                    // If payment amount matches fee amount (within small tolerance), treat as form fee
                    if (abs(floatval($payment_amount) - floatval($fee['amount'])) < 1.00) {
                        $matched = true;
                    }
                }

                if ($matched) {
                    $stmt_up = $pdo->prepare("UPDATE form_fees SET is_collected = 1, collected_at = ?, collected_by = ?, payment_id = ? WHERE fee_id = ?");
                    $stmt_up->execute([date('Y-m-d H:i:s'), $received_by, $payment_id, $fee['fee_id']]);

                    // Notify admins about collected form fee
                    try {
                        $admin_stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_type = 'admin' AND is_active = 1");
                        $admin_stmt->execute();
                        $admins = $admin_stmt->fetchAll(PDO::FETCH_COLUMN);
                        foreach ($admins as $admin_id) {
                            sendNotification($admin_id, 'Form Fee Collected', "Form fee of " . formatCurrency($fee['amount'], true) . " collected for Loan #$loan_id.", 'system');
                        }
                    } catch (PDOException $e) {
                        // ignore
                    }
                }
            }
        } catch (Exception $e) {
            // ignore form fee association errors
        }
        
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as unpaid_count,
                   SUM(total_amount - paid_amount) as remaining_balance
            FROM loan_schedule 
            WHERE loan_id = ? AND status != 'paid'
        ");
        $stmt->execute([$loan_id]);
        $payment_status = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($payment_status['unpaid_count'] == 0 && ($payment_status['remaining_balance'] == 0 || $payment_status['remaining_balance'] === null)) {
            $stmt = $pdo->prepare("UPDATE loans SET status = 'completed', updated_at = CURRENT_TIMESTAMP WHERE loan_id = ?");
            $stmt->execute([$loan_id]);
        }
        
        // Notify all admins when a payment is recorded
        try {
            $loan_info = getLoanById($loan_id);
            if ($loan_info) {
                $customer = getCustomerById($loan_info['customer_id']);
                $customer_name = $customer['customer_name'] ?? 'Unknown';
                
                $admin_stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_type = 'admin' AND is_active = 1");
                $admin_stmt->execute();
                $admins = $admin_stmt->fetchAll(PDO::FETCH_COLUMN);
                
                foreach ($admins as $admin_id) {
                    sendNotification(
                        $admin_id,
                        'New Payment Recorded',
                        "Payment of " . formatCurrency($payment_amount, true) . " received from customer '$customer_name' for Loan ID: #$loan_id",
                        'system',
                        null // sender_id - system notification
                    );
                }
            }
        } catch (PDOException $e) {
            error_log("Failed to send payment notification: " . $e->getMessage());
        }
        
        $message = 'Payment recorded successfully.';
        if ($overpayment > 0) {
            $message .= ' Overpayment: ' . formatCurrency($overpayment);
        }
        
        return ['success' => true, 'message' => $message, 'overpayment' => $overpayment];
    } catch (PDOException $e) {
        error_log("Record payment error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error occurred.'];
    }
}

// Get loan payments
function getLoanPayments($loan_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT lp.*, u.username as received_by_name
        FROM loan_payments lp
        LEFT JOIN users u ON lp.received_by = u.user_id
        WHERE lp.loan_id = ?
        ORDER BY lp.payment_date DESC, lp.created_at DESC
    ");
    $stmt->execute([$loan_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function ensureOfficerApplicationsTable() {
    global $pdo;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS officer_applications (
                application_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                full_name VARCHAR(255) NOT NULL,
                date_of_birth DATE NOT NULL,
                gender ENUM('male','female') NOT NULL,
                national_id VARCHAR(20) NOT NULL,
                primary_phone VARCHAR(30) NOT NULL,
                phone_numbers TEXT NULL,
                address TEXT,
                parents_alive ENUM('yes','no') DEFAULT 'no',
                parents_status VARCHAR(30) DEFAULT 'both_alive',
                father_name VARCHAR(255) NULL,
                father_national_id VARCHAR(20) NULL,
                father_address TEXT NULL,
                father_contacts TEXT NULL,
                mother_name VARCHAR(255) NULL,


                mother_national_id VARCHAR(20) NULL,
                mother_address TEXT NULL,
                mother_contacts TEXT NULL,
                next_of_kin_name VARCHAR(255) NULL,
                next_of_kin_relationship VARCHAR(100) NULL,
                next_of_kin_address TEXT NULL,
                next_of_kin_phone VARCHAR(255) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $column_check = $pdo->query("SHOW COLUMNS FROM officer_applications LIKE 'parents_status'")->fetch();
        if (!$column_check) {
            $pdo->exec("ALTER TABLE officer_applications ADD parents_status VARCHAR(30) DEFAULT 'both_alive' AFTER parents_alive");
        }
    } catch (PDOException $e) {
        error_log("Failed to ensure officer_applications table: " . $e->getMessage());
    }
}

function ensureOfficerDocumentsTable() {
    global $pdo;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS officer_documents (
                document_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                document_category VARCHAR(50) NOT NULL,
                file_name VARCHAR(255) NOT NULL,
                file_path VARCHAR(255) NOT NULL,
                file_type VARCHAR(100) NULL,
                file_size INT NULL,
                description VARCHAR(255) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (PDOException $e) {
        error_log("Failed to ensure officer_documents table: " . $e->getMessage());
    }
}

function ensureOfficerEducationTable() {
    global $pdo;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS officer_education (
                education_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                education_level VARCHAR(150) NOT NULL,
                institution VARCHAR(255) NULL,
                year_completed VARCHAR(20) NULL,
                document_id INT NULL,
                document_path VARCHAR(255) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
                FOREIGN KEY (document_id) REFERENCES officer_documents(document_id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (PDOException $e) {
        error_log("Failed to ensure officer_education table: " . $e->getMessage());
    }
}

// Ensure users table has profile_picture column
function ensureUsersProfilePictureColumn() {
    global $pdo;
    // Profile pictures were removed from the application. Keep this function
    // as a no-op for backward compatibility so callers elsewhere don't fail.
    return;
}

// Get loan schedule
function getLoanSchedule($loan_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT * FROM loan_schedule 
        WHERE loan_id = ?
        ORDER BY installment_number ASC
    ");
    $stmt->execute([$loan_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Check loan_schedule for past-due unpaid installments, mark them as overdue
// and update the parent loan status. Sends a notification to the assigned
// officer for any loan whose status was changed to 'overdue'.
function checkAndUpdateOverdueLoans() {
    global $pdo;
    try {
        // Find installments that are past due and not paid
        $stmt = $pdo->prepare("SELECT ls.loan_id, MIN(ls.due_date) as next_overdue_date FROM loan_schedule ls WHERE ls.status != 'paid' AND ls.due_date < CURDATE() GROUP BY ls.loan_id");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $updatedLoans = [];

        foreach ($rows as $r) {
            $loan_id = (int)$r['loan_id'];
            $next_overdue = $r['next_overdue_date'];

            // Update schedule rows to overdue where applicable
            $u = $pdo->prepare("UPDATE loan_schedule SET status = 'overdue' WHERE loan_id = ? AND status != 'paid' AND due_date < CURDATE()");
            $u->execute([$loan_id]);

            // Fetch current loan to check status and officer
            $loan_stmt = $pdo->prepare("SELECT loan_id, status, officer_id FROM loans WHERE loan_id = ? LIMIT 1");
            $loan_stmt->execute([$loan_id]);
            $loan = $loan_stmt->fetch(PDO::FETCH_ASSOC);
            if ($loan) {
                $current_status = strtolower($loan['status'] ?? '');
                // Prevent rejected loans from being marked overdue
                if ($current_status === 'rejected') {
                    continue;
                }
                if (!in_array($current_status, ['completed','overdue'])) {
                    // Set loan status to overdue if not already
                    if ($current_status !== 'overdue') {
                        $up = $pdo->prepare("UPDATE loans SET status = 'overdue', updated_at = CURRENT_TIMESTAMP WHERE loan_id = ?");
                        $up->execute([$loan_id]);
                    }

                    // Send notification ONLY to the assigned officer (and optionally admins)
                    $title = 'Loan Past Due: #' . $loan_id;
                    $message = "Loan #$loan_id has past-due installments (next overdue date: " . ($next_overdue ?: 'N/A') . "). Please review and follow up.";

                    $recipients = [];
                    // Officer assigned to this loan
                    if (!empty($loan['officer_id'])) {
                        $recipients[] = $loan['officer_id'];
                    }
                    // Notify all admins
                    try {
                        $adminStmt = $pdo->prepare("SELECT user_id FROM users WHERE user_type = 'admin' AND is_active = 1");
                        $adminStmt->execute();
                        $admins = $adminStmt->fetchAll(PDO::FETCH_COLUMN);
                        $recipients = array_merge($recipients, $admins);
                    } catch (PDOException $e) {}

                    $recipients = array_unique($recipients);
                    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = ? AND created_at >= (NOW() - INTERVAL 24 HOUR)");
                    foreach ($recipients as $user_id) {
                        try {
                            $checkStmt->execute([$user_id, $title]);
                            $recent = (int)$checkStmt->fetchColumn();
                            if ($recent === 0) {
                                sendNotification($user_id, $title, $message, 'loan', null);
                                error_log('Overdue notification sent to user ' . $user_id . ' for loan ' . $loan_id);
                            } else {
                                error_log('Overdue notification suppressed for user ' . $user_id . ' (already notified within 24 hours)');
                            }
                        } catch (Exception $e) {
                            error_log('Failed to notify user ' . $user_id . ' about overdue loan #' . $loan_id . ': ' . $e->getMessage());
                        }
                    }

                    $updatedLoans[] = $loan_id;
                }
            }
        }

        return $updatedLoans;
    } catch (PDOException $e) {
        error_log('checkAndUpdateOverdueLoans error: ' . $e->getMessage());
        return [];
    }
}

// Wrapper kept for backward compatibility; calls the updater and returns boolean
function checkAndNotifyOverdueLoans() {
    $updated = checkAndUpdateOverdueLoans();
    return !empty($updated);
}

// ============================================
// Notification Functions
// ============================================

function sendNotification($user_id, $title, $message, $type = 'system', $sender_id = null) {
    global $pdo;
    
    try {
        // Validate user_id
        if (empty($user_id) || !is_numeric($user_id)) {
            error_log("Invalid user_id for notification: " . var_export($user_id, true));
            return false;
        }
        
        // Check if notifications table exists
        $table_check = $pdo->query("SHOW TABLES LIKE 'notifications'")->fetch();
        if (!$table_check) {
            error_log("Notifications table does not exist");
            return false;
        }
        
        // Check if user exists
        $user_check = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ?");
        $user_check->execute([$user_id]);
        if (!$user_check->fetch()) {
            error_log("User ID $user_id does not exist for notification");
            return false;
        }
        
        // Check if sender_id column exists
        $sender_col_check = $pdo->query("SHOW COLUMNS FROM notifications LIKE 'sender_id'")->fetch();
        $created_by_col_check = $pdo->query("SHOW COLUMNS FROM notifications LIKE 'created_by'")->fetch();
        
        if ($sender_col_check && $created_by_col_check) {
            // Both columns exist, use full query
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, notification_type, is_read, sender_id, created_by, created_at)
                VALUES (?, ?, ?, ?, 0, ?, ?, NOW())
            ");
            $result = $stmt->execute([$user_id, $title, $message, $type, $sender_id, $sender_id]);
        } elseif ($sender_col_check) {
            // Only sender_id exists
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, notification_type, is_read, sender_id, created_at)
                VALUES (?, ?, ?, ?, 0, ?, NOW())
            ");
            $result = $stmt->execute([$user_id, $title, $message, $type, $sender_id]);
        } else {
            // Neither column exists, use basic query
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, notification_type, is_read, created_at)
                VALUES (?, ?, ?, ?, 0, NOW())
            ");
            $result = $stmt->execute([$user_id, $title, $message, $type]);
        }
        
        if (!$result) {
            error_log("Failed to insert notification. User ID: $user_id, Title: $title");
            return false;
        }
        
        return true;
    } catch (PDOException $e) {
        error_log("Notification error: " . $e->getMessage() . " | User ID: $user_id | Title: $title | Sender ID: " . ($sender_id ?? 'null'));
        return false;
    }
}

function sendNotificationReply($notification_id, $from_user_id, $reply_message) {
    global $pdo;
    
    try {
        // Check if created_by column exists
        $col_check = $pdo->query("SHOW COLUMNS FROM notifications LIKE 'created_by'")->fetch();
        
        if ($col_check) {
            // include notification_type so we can enforce reply rules
            $notification = $pdo->prepare("SELECT user_id, sender_id, created_by, notification_type FROM notifications WHERE notification_id = ?");
        } else {
            // fallback when created_by column missing; still include notification_type
            $notification = $pdo->prepare("SELECT user_id, sender_id, sender_id as created_by, notification_type FROM notifications WHERE notification_id = ?");
        }
        $notification->execute([$notification_id]);
        $notif_data = $notification->fetch(PDO::FETCH_ASSOC);
        
        if (!$notif_data) {
            return ['success' => false, 'message' => 'Notification not found'];
        }

        // Do not allow replies to system, loan, or payment notifications
        if (isset($notif_data['notification_type'])) {
            $notif_type = strtolower($notif_data['notification_type']);
            if (in_array($notif_type, ['system', 'loan', 'payment'])) {
                return ['success' => false, 'message' => 'Replies are not permitted for this notification type'];
            }
        }
        
        // Determine who to send reply to: sender_id first, then created_by, then original user_id
        $to_user_id = $notif_data['sender_id'] ?? $notif_data['created_by'] ?? $notif_data['user_id'];
        
        // If notification was sent to current user, reply goes to sender/creator
        // If notification was sent by current user, they can't reply to themselves
        if ($notif_data['user_id'] == $from_user_id) {
            // Current user received this notification, reply to sender/creator
            $to_user_id = $notif_data['sender_id'] ?? $notif_data['created_by'] ?? null;
        } else {
            // Current user sent this notification, reply goes to recipient
            $to_user_id = $notif_data['user_id'];
        }
        
        // Only block replies if sender and recipient are truly the same user
        if (!$to_user_id || ($from_user_id == $to_user_id && $notif_data['user_id'] == $from_user_id && $notif_data['sender_id'] == $from_user_id)) {
            return ['success' => false, 'message' => 'Cannot reply to your own notification'];
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO notification_replies (notification_id, from_user_id, to_user_id, reply_message, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$notification_id, $from_user_id, $to_user_id, $reply_message]);
        
        $from_user = getUserById($from_user_id);
        $from_name = $from_user ? $from_user['username'] : 'Unknown';
        
        $notification_title = $pdo->prepare("SELECT title FROM notifications WHERE notification_id = ?");
        $notification_title->execute([$notification_id]);
        $notif_title = $notification_title->fetchColumn();
        
        $reply_title = "Reply to: " . ($notif_title ?: 'Your notification');
        $reply_message_text = "Reply from $from_name:\n\n$reply_message";
        
        sendNotification($to_user_id, $reply_title, $reply_message_text, 'system', $from_user_id);
        
        return ['success' => true, 'message' => 'Reply sent successfully'];
    } catch (PDOException $e) {
        error_log("Reply error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

function getNotificationReplies($notification_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT nr.*, u.username as from_username
            FROM notification_replies nr
            LEFT JOIN users u ON nr.from_user_id = u.user_id
            WHERE nr.notification_id = ?
            ORDER BY nr.created_at ASC
        ");
        $stmt->execute([$notification_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get replies error: " . $e->getMessage());
        return [];
    }
}

function getUserNotifications($user_id, $limit = 10) {
    global $pdo;
    
    try {
        // Check if created_by column exists
        $columns = $pdo->query("SHOW COLUMNS FROM notifications LIKE 'created_by'")->fetch();
        
        if ($columns) {
            // Column exists, use full query
            $sql = "SELECT n.*, 
                    sender.username as sender_username,
                    creator.username as creator_username
                    FROM notifications n
                    LEFT JOIN users sender ON n.sender_id = sender.user_id
                    LEFT JOIN users creator ON n.created_by = creator.user_id
                    WHERE n.user_id = ?
                    ORDER BY n.created_at DESC
                    LIMIT ?";
        } else {
            // Column doesn't exist, use fallback query without created_by
            $sql = "SELECT n.*, 
                    sender.username as sender_username,
                    NULL as creator_username
                    FROM notifications n
                    LEFT JOIN users sender ON n.sender_id = sender.user_id
                    WHERE n.user_id = ?
                    ORDER BY n.created_at DESC
                    LIMIT ?";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // If created_by column doesn't exist, set it to sender_id for compatibility
        if (!$columns) {
            foreach ($notifications as &$notif) {
                $notif['created_by'] = $notif['sender_id'] ?? null;
            }
        }
        
        return $notifications;
    } catch (PDOException $e) {
        error_log("Get notifications error: " . $e->getMessage());
        return [];
    }
}

function markNotificationAsRead($notification_id) {
    global $pdo;
    
    if (!is_numeric($notification_id)) {
        return false;
    }
    
    try {
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 1
            WHERE notification_id = ?
        ");
        return $stmt->execute([$notification_id]);
    } catch (PDOException $e) {
        error_log("Mark notification read error: " . $e->getMessage());
        return false;
    }
}

// ============================================
// Utility Functions
// ============================================

// Format currency
function formatCurrency($amount, $show_currency = false) {
    // Always round up to the next whole number for display (business requirement)
    // Use ceil for positive values, handle negative amounts gracefully by using ceil too
    $rounded = (int) ceil((float)$amount);
    if ($show_currency) {
        return 'UGX ' . number_format($rounded, 0);
    }
    return number_format($rounded, 0);
}

/**
 * Format interest rate with 2 decimal places
 */
function formatInterestRate($rate) {
    return number_format((float)$rate, 2);
}

/**
 * Resolve a stored relative/absolute file path into an absolute path on disk.
 */
function resolveStoredFilePath($stored_path) {
    if (empty($stored_path)) {
        return null;
    }

    // Normalise slashes and trim redundant prefixes
    $normalized = str_replace('\\', '/', $stored_path);
    $normalized = preg_replace('#/+#', '/', $normalized);
    $normalized = ltrim($normalized, '/');

    $candidates = [];

    // If an absolute path was provided, test it first
    $starts_with_slash = substr($stored_path, 0, 1) === '/' || substr($stored_path, 0, 1) === '\\';
    if (preg_match('#^[A-Za-z]:/#', $stored_path) || $starts_with_slash) {
        $candidates[] = $stored_path;
    }

    $project_root = realpath(__DIR__);
    $parent_root = dirname($project_root);

    $candidates[] = $project_root . DIRECTORY_SEPARATOR . $normalized;
    $candidates[] = $parent_root . DIRECTORY_SEPARATOR . $normalized;

    if (!empty($_SERVER['DOCUMENT_ROOT'])) {
        $doc_root = realpath($_SERVER['DOCUMENT_ROOT']);
        if ($doc_root) {
            $candidates[] = $doc_root . DIRECTORY_SEPARATOR . $normalized;
        }
    }

    foreach ($candidates as $candidate) {
        if (!$candidate) {
            continue;
        }

        $candidate_path = str_replace('/', DIRECTORY_SEPARATOR, $candidate);

        if (file_exists($candidate_path)) {
            $real = realpath($candidate_path);
            return $real ?: $candidate_path;
        }
    }

    return null;
}

function uploadCustomerDocument($customer_id, $file, $description = '', $uploaded_by = null) {
    global $pdo;
    
    $allowed_types = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/gif',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];
    $max_size = 10 * 1024 * 1024; // 10MB limit per requirements
    
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Invalid file upload'];
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize directive in php.ini',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE directive in HTML form',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
        ];
        $error_msg = $error_messages[$file['error']] ?? 'Unknown upload error (code: ' . $file['error'] . ')';
        return ['success' => false, 'message' => $error_msg];
    }
    
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File size exceeds 10MB limit'];
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        return ['success' => false, 'message' => 'Invalid file type. Allowed: Images (JPG, PNG, GIF) and Documents (PDF, DOC, DOCX)'];
    }
    
    // Ensure uploads directory exists inside the project root
    $base_upload_dir = __DIR__ . '/uploads/customers/';
    if (!is_dir($base_upload_dir)) {
        if (!mkdir($base_upload_dir, 0755, true)) {
            return ['success' => false, 'message' => 'Failed to create upload directory'];
        }
    }
    
    $upload_dir = $base_upload_dir . $customer_id . '/';
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            return ['success' => false, 'message' => 'Failed to create customer upload directory'];
        }
    }
    
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $file_name = uniqid('doc_', true) . '.' . $file_extension;
    $file_path = $upload_dir . $file_name;
    
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
        $error_msg = 'Failed to save file';
        if (!is_writable($upload_dir)) {
            $error_msg .= ' - Directory is not writable';
        }
        return ['success' => false, 'message' => $error_msg];
    }
    
    // Store relative path from project root
    $relative_path = 'uploads/customers/' . $customer_id . '/' . $file_name;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO customer_documents (customer_id, document_name, file_path, file_type, file_size, uploaded_by, description)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $customer_id,
            $file['name'],
            $relative_path,
            $mime_type,
            $file['size'],
            $uploaded_by,
            $description
        ]);
        
        return ['success' => true, 'document_id' => $pdo->lastInsertId(), 'file_path' => $relative_path];
    } catch (PDOException $e) {
        unlink($file_path);
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

function getCustomerDocuments($customer_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT cd.*, u.username as uploaded_by_name
            FROM customer_documents cd
            LEFT JOIN users u ON cd.uploaded_by = u.user_id
            WHERE cd.customer_id = ?
            ORDER BY cd.created_at DESC
        ");
        $stmt->execute([$customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get documents error: " . $e->getMessage());
        return [];
    }
}

function deleteCustomerDocument($document_id, $customer_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT file_path FROM customer_documents WHERE document_id = ? AND customer_id = ?");
        $stmt->execute([$document_id, $customer_id]);
        $document = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($document) {
            $file_path = resolveStoredFilePath($document['file_path']);
            if ($file_path && file_exists($file_path)) {
                unlink($file_path);
            }
            
            $stmt = $pdo->prepare("DELETE FROM customer_documents WHERE document_id = ? AND customer_id = ?");
            $stmt->execute([$document_id, $customer_id]);
            
            return ['success' => true];
        }
        
        return ['success' => false, 'message' => 'Document not found'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

// Upload officer document
function uploadOfficerDocument($user_id, $file, $category, $description = '') {
    global $pdo;
    
    $allowed_types = [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/gif',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];
    $max_size = 10 * 1024 * 1024; // 10MB limit
    
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Invalid file upload'];
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize directive in php.ini',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE directive in HTML form',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
        ];
        $error_msg = $error_messages[$file['error']] ?? 'Unknown upload error (code: ' . $file['error'] . ')';
        return ['success' => false, 'message' => $error_msg];
    }
    
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File size exceeds 10MB limit'];
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        return ['success' => false, 'message' => 'Invalid file type. Allowed: Images (JPG, PNG, GIF) and Documents (PDF, DOC, DOCX)'];
    }
    
    // Ensure uploads directory exists
    $base_upload_dir = __DIR__ . '/uploads/officers/';
    if (!is_dir($base_upload_dir)) {
        if (!mkdir($base_upload_dir, 0755, true)) {
            return ['success' => false, 'message' => 'Failed to create upload directory'];
        }
    }
    
    $upload_dir = $base_upload_dir . $user_id . '/';
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            return ['success' => false, 'message' => 'Failed to create officer upload directory'];
        }
    }
    
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $file_name = uniqid('doc_', true) . '.' . $file_extension;
    $file_path = $upload_dir . $file_name;
    
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
        $error_msg = 'Failed to save file';
        if (!is_writable($upload_dir)) {
            $error_msg .= ' - Directory is not writable';
        }
        return ['success' => false, 'message' => $error_msg];
    }
    
    // Store relative path from project root
    $relative_path = 'uploads/officers/' . $user_id . '/' . $file_name;
    
    try {
        ensureOfficerDocumentsTable();
        $stmt = $pdo->prepare("
            INSERT INTO officer_documents (user_id, document_category, file_name, file_path, file_type, file_size, description)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $user_id,
            $category,
            $file['name'],
            $relative_path,
            $mime_type,
            $file['size'],
            $description
        ]);
        
        return ['success' => true, 'document_id' => $pdo->lastInsertId(), 'file_path' => $relative_path];
    } catch (PDOException $e) {
        unlink($file_path);
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

// Save officer education record
function saveOfficerEducation($user_id, $education_level, $institution, $year_completed, $document_id = null, $document_path = null) {
    global $pdo;
    
    try {
        ensureOfficerEducationTable();
        $stmt = $pdo->prepare("
            INSERT INTO officer_education (user_id, education_level, institution, year_completed, document_id, document_path)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $user_id,
            $education_level,
            $institution,
            $year_completed,
            $document_id,
            $document_path
        ]);
        
        return ['success' => true, 'education_id' => $pdo->lastInsertId()];
    } catch (PDOException $e) {
        error_log("Save officer education error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

// Get officer documents
function getOfficerDocuments($user_id, $category = null) {
    global $pdo;
    
    try {
        // Make sure the officer_documents table exists (auto-create if missing)
        if (function_exists('ensureOfficerDocumentsTable')) {
            ensureOfficerDocumentsTable();
        }
        $sql = "
            SELECT * FROM officer_documents
            WHERE user_id = ?
        ";
        $params = [$user_id];
        
        if ($category) {
            $sql .= " AND document_category = ?";
            $params[] = $category;
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get officer documents error: " . $e->getMessage());
        return [];
    }
}

// Get officer education records
function getOfficerEducation($user_id) {
    global $pdo;
    
    try {
        // Ensure education and related documents tables exist
        if (function_exists('ensureOfficerEducationTable')) {
            ensureOfficerEducationTable();
        }
        if (function_exists('ensureOfficerDocumentsTable')) {
            ensureOfficerDocumentsTable();
        }
        $stmt = $pdo->prepare("
            SELECT * FROM officer_education
            WHERE user_id = ?
            ORDER BY 
                CASE education_level
                    WHEN 'UCE' THEN 1
                    WHEN 'UACE' THEN 2
                    WHEN 'Certificate' THEN 3
                    WHEN 'Diploma' THEN 4
                    WHEN 'Bachelor' THEN 5
                    WHEN 'Master' THEN 6
                    WHEN 'PhD' THEN 7
                    ELSE 8
                END,
                year_completed DESC
        ");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get officer education error: " . $e->getMessage());
        return [];
    }
}

// Get overpayment amount for a loan
function getLoanOverpayment($loan_id) {
    global $pdo;
    
    try {
        // Check if overpayment column exists
        $col_check = $pdo->query("SHOW COLUMNS FROM loan_payments LIKE 'overpayment'")->fetch();
        
        if ($col_check) {
            $stmt = $pdo->prepare("SELECT SUM(overpayment) as total_overpayment FROM loan_payments WHERE loan_id = ?");
            $stmt->execute([$loan_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total_overpayment'] ?? 0;
        } else {
            // Calculate from notes or payment amounts
            $stmt = $pdo->prepare("
                SELECT SUM(payment_amount) as total_paid
                FROM loan_payments 
                WHERE loan_id = ?
            ");
            $stmt->execute([$loan_id]);
            $payments = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $stmt = $pdo->prepare("
                SELECT SUM(total_amount) as total_due
                FROM loan_schedule 
                WHERE loan_id = ?
            ");
            $stmt->execute([$loan_id]);
            $schedule = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $overpayment = ($payments['total_paid'] ?? 0) - ($schedule['total_due'] ?? 0);
            return max(0, $overpayment);
        }
    } catch (PDOException $e) {
        error_log("Get overpayment error: " . $e->getMessage());
        return 0;
    }
}

// Format date
function formatDate($date, $format = 'M j, Y') {
    if (empty($date)) return '';
    return date($format, strtotime($date));
}

// Calculate loan statistics
function getLoanStatistics($customer_id = null, $officer_id = null) {
    global $pdo;
    
    $where = "WHERE 1=1";
    $params = [];
    
    if ($customer_id) {
        $where .= " AND customer_id = ?";
        $params[] = $customer_id;
    }
    
    if ($officer_id) {
        $where .= " AND officer_id = ?";
        $params[] = $officer_id;
    }
    
    $stats = [];
    // If the loans table doesn't exist yet, return zeroed stats to avoid fatal errors
    try {
        $tbl = $pdo->query("SHOW TABLES LIKE 'loans'")->fetch();
        if (!$tbl) {
            return [
                'total_loans' => 0,
                'pending_loans' => 0,
                'approved_loans' => 0,
                'active_loans' => 0,
                'total_loan_amount' => 0,
                'total_collections' => 0
            ];
        }
    } catch (PDOException $e) {
        error_log('Table check failed in getLoanStatistics: ' . $e->getMessage());
        return [
            'total_loans' => 0,
            'pending_loans' => 0,
            'approved_loans' => 0,
            'active_loans' => 0,
            'total_loan_amount' => 0,
            'total_collections' => 0
        ];
    }
    
    // Total loans (exclude rejected loans from totals)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans $where AND LOWER(status) != 'rejected'");
    $stmt->execute($params);
    $stats['total_loans'] = $stmt->fetchColumn();
    
    // Pending loans
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans $where AND status = 'pending'");
    $stmt->execute($params);
    $stats['pending_loans'] = $stmt->fetchColumn();
    
    // Approved loans
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans $where AND status = 'approved'");
    $stmt->execute($params);
    $stats['approved_loans'] = $stmt->fetchColumn();
    
    // Active loans
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM loans $where AND status = 'active'");
    $stmt->execute($params);
    $stats['active_loans'] = $stmt->fetchColumn();
    
    // Total loan amount (exclude rejected loans)
    $stmt = $pdo->prepare("SELECT SUM(loan_amount) FROM loans $where AND LOWER(status) != 'rejected'");
    $stmt->execute($params);
    $stats['total_loan_amount'] = $stmt->fetchColumn() ?: 0;
    
    // Total collections
    $where_payments = "WHERE 1=1";
    $params_payments = [];
    if ($customer_id) {
        $where_payments .= " AND loan_id IN (SELECT loan_id FROM loans WHERE customer_id = ?)";
        $params_payments[] = $customer_id;
    }
    if ($officer_id) {
        $where_payments .= " AND loan_id IN (SELECT loan_id FROM loans WHERE officer_id = ?)";
        $params_payments[] = $officer_id;
    }
    
    $stmt = $pdo->prepare("SELECT SUM(payment_amount) FROM loan_payments $where_payments");
    $stmt->execute($params_payments);
    $stats['total_collections'] = $stmt->fetchColumn() ?: 0;
    
    return $stats;
}

// Log audit trail
function logAudit($user_id, $action, $table_name = null, $record_id = null, $old_values = null, $new_values = null) {
    global $pdo;
    
    try {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        
        $stmt = $pdo->prepare("
            INSERT INTO audit_log (user_id, action, table_name, record_id, old_values, new_values, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $user_id,
            $action,
            $table_name,
            $record_id,
            $old_values ? json_encode($old_values) : null,
            $new_values ? json_encode($new_values) : null,
            $ip_address
        ]);
    } catch (PDOException $e) {
        error_log("Audit log error: " . $e->getMessage());
        return false;
    }
}

// Ensure form_fees table exists (create if missing)
function ensureFormFeesTable() {
    global $pdo;
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS form_fees (
            fee_id INT AUTO_INCREMENT PRIMARY KEY,
            loan_id INT NOT NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            is_collected TINYINT(1) NOT NULL DEFAULT 0,
            collected_at DATETIME NULL,
            collected_by INT NULL,
            payment_id INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (loan_id),
            INDEX (is_collected)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (PDOException $e) {
        error_log("Failed to ensure form_fees table: " . $e->getMessage());
    }
}

// Create table on load (safe no-op if table exists)
try {
    ensureFormFeesTable();
} catch (Throwable $t) {
    error_log('ensureFormFeesTable failed: ' . $t->getMessage());
}
// Ensure savings tables exist for the Savings Module (creates if missing)
function ensureSavingsTables() {
    global $pdo;
    try {
        // Create savings_customers table
        $pdo->exec("CREATE TABLE IF NOT EXISTS savings_customers (
            savings_customer_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT NULL,
            customer_name VARCHAR(100) NOT NULL,
            national_id VARCHAR(50) DEFAULT NULL UNIQUE,
            date_of_birth DATE NOT NULL,
            gender ENUM('male','female') DEFAULT NULL,
            phone VARCHAR(20) NOT NULL,
            email VARCHAR(100) DEFAULT NULL,
            address TEXT DEFAULT NULL,
            occupation VARCHAR(100) DEFAULT NULL,
            employer VARCHAR(100) DEFAULT NULL,
            monthly_income DECIMAL(12,2) DEFAULT NULL,
            next_of_kin_name VARCHAR(100) DEFAULT NULL,
            next_of_kin_phone VARCHAR(20) DEFAULT NULL,
            next_of_kin_relationship VARCHAR(50) DEFAULT NULL,
            next_of_kin_address TEXT DEFAULT NULL,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY `user_id` (`user_id`),
            KEY `phone` (`phone`),
            CONSTRAINT fk_savings_customer_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS savings_accounts (
            savings_id INT AUTO_INCREMENT PRIMARY KEY,
            savings_customer_id INT NOT NULL,
            initial_deposit DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            duration_months INT DEFAULT NULL,
            status ENUM('active','matured','closed') NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            created_by INT DEFAULT NULL,
            updated_at DATETIME DEFAULT NULL,
            updated_by INT DEFAULT NULL,
            INDEX idx_customer_id (savings_customer_id),
            CONSTRAINT fk_savings_customer FOREIGN KEY (savings_customer_id) REFERENCES savings_customers(savings_customer_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS savings_transactions (
            transaction_id INT AUTO_INCREMENT PRIMARY KEY,
            savings_id INT NOT NULL,
            transaction_type ENUM('deposit','withdrawal') NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            transaction_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            performed_by INT DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_savings_id (savings_id),
            CONSTRAINT fk_savings_tx_savings FOREIGN KEY (savings_id) REFERENCES savings_accounts(savings_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (PDOException $e) {
        error_log('Failed to ensure savings tables: ' . $e->getMessage());
    }
}

// Auto-create savings tables on load if they don't exist (safe no-op if already present)
try {
    ensureSavingsTables();
} catch (Throwable $t) {
    error_log('ensureSavingsTables failed: ' . $t->getMessage());
}

// ============================================
// Savings Module Functions
// ============================================

/**
 * Create a savings account for a savings customer. Optionally creates an initial deposit transaction.
 */
function createSavingsAccount($savings_customer_id, $deposit_amount = 0.00, $duration_months = null, $created_by = null) {
    global $pdo;

    if ($created_by === null && isset($_SESSION['user_id'])) {
        $created_by = $_SESSION['user_id'];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO savings_accounts (savings_customer_id, initial_deposit, duration_months, created_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$savings_customer_id, $deposit_amount, $duration_months, $created_by]);
        $savings_id = $pdo->lastInsertId();

        if ($deposit_amount > 0) {
            // record initial deposit transaction
            $tx = recordSavingsTransaction($savings_id, 'deposit', $deposit_amount, date('Y-m-d H:i:s'), $created_by, 'Initial deposit');
            if (empty($tx['success'])) {
                $pdo->rollBack();
                return ['success' => false, 'message' => $tx['message'] ?? 'Failed to record initial deposit'];
            }
        }

        $pdo->commit();

        // Audit
        logAudit($created_by, 'Create Savings Account', 'savings_accounts', $savings_id, null, ['savings_customer_id' => $savings_customer_id, 'initial_deposit' => $deposit_amount, 'duration_months' => $duration_months]);

        return ['success' => true, 'savings_id' => $savings_id];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Create savings account error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Database error creating savings account.'];
    }
}

/**
 * Record a savings transaction (deposit or withdrawal).
 */
function recordSavingsTransaction($savings_id, $type, $amount, $transaction_date = null, $performed_by = null, $notes = null) {
    global $pdo;

    $type = strtolower($type);
    if (!in_array($type, ['deposit', 'withdrawal'])) {
        return ['success' => false, 'message' => 'Invalid transaction type'];
    }

    if ($performed_by === null && isset($_SESSION['user_id'])) {
        $performed_by = $_SESSION['user_id'];
    }

    if ($transaction_date === null) {
        $transaction_date = date('Y-m-d H:i:s');
    }

    try {
        // For withdrawals, ensure sufficient balance
        if ($type === 'withdrawal') {
            $balance = getSavingsBalance($savings_id);
            if ($balance === false) {
                return ['success' => false, 'message' => 'Savings account not found'];
            }
            if ($amount > $balance) {
                return ['success' => false, 'message' => 'Insufficient savings balance'];
            }
        }

        $stmt = $pdo->prepare("INSERT INTO savings_transactions (savings_id, transaction_type, amount, transaction_date, performed_by, notes) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$savings_id, $type, $amount, $transaction_date, $performed_by, $notes]);
        $transaction_id = $pdo->lastInsertId();

        // Optionally update savings account status (e.g., mark matured) - left to scheduler or business rules

        // Audit log
        logAudit($performed_by, ucfirst($type) . ' Savings', 'savings_transactions', $transaction_id, null, ['savings_id' => $savings_id, 'amount' => $amount]);

        return ['success' => true, 'transaction_id' => $transaction_id];
    } catch (PDOException $e) {
        error_log('Record savings transaction error: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Database error recording transaction'];
    }
}

/**
 * Get current balance for a savings account.
 */
function getSavingsBalance($savings_id) {
    global $pdo;

    try {
        $stmt = $pdo->prepare("SELECT initial_deposit FROM savings_accounts WHERE savings_id = ? LIMIT 1");
        $stmt->execute([$savings_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return false;

        $initial = floatval($row['initial_deposit']);

        $stmt2 = $pdo->prepare("SELECT
            COALESCE((SELECT SUM(amount) FROM savings_transactions t WHERE t.savings_id = s.savings_id AND t.transaction_type = 'deposit'), 0) AS deposits,
            COALESCE((SELECT SUM(amount) FROM savings_transactions t2 WHERE t2.savings_id = s.savings_id AND t2.transaction_type = 'withdrawal'), 0) AS withdrawals
            FROM savings_accounts s WHERE s.savings_id = ? LIMIT 1");
        $stmt2->execute([$savings_id]);
        $sums = $stmt2->fetch(PDO::FETCH_ASSOC);

        $deposits = floatval($sums['deposits'] ?? 0);
        $withdrawals = floatval($sums['withdrawals'] ?? 0);

        return $initial + $deposits - $withdrawals;
    } catch (PDOException $e) {
        error_log('Get savings balance error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Get all savings accounts for a savings customer with balances.
 */
function getCustomerSavings($savings_customer_id) {
    global $pdo;

    try {
        $sql = "SELECT s.*,
            (s.initial_deposit +
             COALESCE((SELECT SUM(amount) FROM savings_transactions t WHERE t.savings_id = s.savings_id AND t.transaction_type = 'deposit'), 0) -
             COALESCE((SELECT SUM(amount) FROM savings_transactions t2 WHERE t2.savings_id = s.savings_id AND t2.transaction_type = 'withdrawal'), 0)
            ) AS balance
            FROM savings_accounts s
            WHERE s.savings_customer_id = ?
            ORDER BY s.savings_id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$savings_customer_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Get customer savings error: ' . $e->getMessage());
        return [];
    }
}

// Get next expected installment amount and remaining balance for a loan
function getLoanNextExpectedAndRemaining($loan_id) {
    global $pdo;
    try {
        // Remaining balance = sum(total_amount - paid_amount) for unpaid schedule rows
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount - IFNULL(paid_amount,0)),0) as remaining_balance FROM loan_schedule WHERE loan_id = ? AND status != 'paid'");
        $stmt->execute([$loan_id]);
        $remaining = floatval($stmt->fetchColumn() ?: 0);

        // Next expected = the earliest unpaid schedule's total_amount
        $stmt2 = $pdo->prepare("SELECT total_amount FROM loan_schedule WHERE loan_id = ? AND status != 'paid' ORDER BY due_date ASC, installment_number ASC LIMIT 1");
        $stmt2->execute([$loan_id]);
        $next = floatval($stmt2->fetchColumn() ?: 0);

        // Compute expected total (sum of all scheduled total_amount). If schedule not present, fall back to simple interest calculation
        $stmt3 = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM loan_schedule WHERE loan_id = ?");
        $stmt3->execute([$loan_id]);
        $expected_total = floatval($stmt3->fetchColumn() ?: 0);

        if ($expected_total <= 0) {
            // Fallback: try to compute from loans table (principal + simple interest)
            $stmtL = $pdo->prepare("SELECT loan_amount, interest_rate FROM loans WHERE loan_id = ? LIMIT 1");
            $stmtL->execute([$loan_id]);
            $ln = $stmtL->fetch(PDO::FETCH_ASSOC);
            if ($ln) {
                $principal = floatval($ln['loan_amount'] ?? 0);
                $rate = floatval($ln['interest_rate'] ?? 0);
                // rate may be percentage (e.g., 5 for 5%), treat as percent
                if ($rate > 1) $rate = $rate / 100;
                $expected_total = $principal + ($principal * $rate);
            }
        }

        // Total paid towards this loan excluding form-fee payments (principal=0 AND interest=0)
        // Also include waiver (credit) payments which reduce the outstanding balance
        $stmtPaid = $pdo->prepare("
            SELECT COALESCE(SUM(
                CASE 
                    WHEN payment_method = 'waivered' THEN payment_amount
                    WHEN NOT (principal_amount = 0 AND interest_amount = 0) THEN payment_amount
                    ELSE 0
                END
            ),0)
            FROM loan_payments WHERE loan_id = ?
        ");
        $stmtPaid->execute([$loan_id]);
        $total_paid = floatval($stmtPaid->fetchColumn() ?: 0);

        // Remaining balance is expected total minus paid
        $remaining_balance = max(0, $expected_total - $total_paid);

        return [
            'next_expected' => $next,
            'expected_total' => $expected_total,
            'remaining_balance' => $remaining_balance,
            'total_paid' => $total_paid
        ];
    } catch (PDOException $e) {
        error_log('getLoanNextExpectedAndRemaining error: ' . $e->getMessage());
        return ['next_expected' => 0, 'expected_total' => 0, 'remaining_balance' => 0, 'total_paid' => 0];
    }
}
