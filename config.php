<?php
// Session setup for LMS
if (session_status() === PHP_SESSION_NONE) {
    session_name('LMS_INTEGRATED_SESSION');
    session_set_cookie_params([
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'],
        'secure' => false, // Set to true if using https
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}
// Loan Management System - Cloud-Ready Database Configuration
// Supports environment variables for cloud deployment

// Set error reporting to production-safe levels (log errors, don't display warnings for notices)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors/warnings in production
ini_set('log_errors', 1);      // Log errors instead
ini_set('error_log', __DIR__ . '/error.log');

// Normalize timezone (default to Africa/Nairobi; allow override via APP_TIMEZONE env)
$app_tz = getenv('APP_TIMEZONE') ?: 'Africa/Nairobi';
@date_default_timezone_set($app_tz);
// Ensure PHP's date.timezone ini value is set too (helps some environments)
@ini_set('date.timezone', $app_tz);

// Get database credentials from environment variables or use defaults
$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'loans_db';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') ?: '';

// Create database/tables automatically if they are missing (safe, no data loss)
if (!function_exists('ensureCoreTables')) {
    /**
     * Create required tables if they are missing (no DROP statements to avoid data loss).
     */
    function ensureCoreTables(PDO $pdo): void
    {
        $existing = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        $existing = array_change_key_case(array_flip($existing), CASE_LOWER);

        $schemas = [
            'users' => "CREATE TABLE IF NOT EXISTS `users` (
                `user_id` int NOT NULL AUTO_INCREMENT,
                `username` varchar(100) NOT NULL,
                `email` varchar(100) NOT NULL,
                `phone` varchar(20) NOT NULL,
                `password` varchar(255) NOT NULL,
                `password_visible` text DEFAULT NULL COMMENT 'Encrypted reversible password for admin viewing',
                `user_type` enum('admin','officer','customer') DEFAULT 'customer',
                `is_active` tinyint(1) DEFAULT '1',
                `can_change_password` tinyint(1) DEFAULT '0',
                `theme_preference` enum('light', 'dark') DEFAULT 'light',
                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`user_id`),
                UNIQUE KEY `email` (`email`),
                UNIQUE KEY `phone` (`phone`),
                KEY `user_type` (`user_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'officer_applications' => "CREATE TABLE IF NOT EXISTS `officer_applications` (
                `application_id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NOT NULL,
                `full_name` VARCHAR(255) NOT NULL,
                `date_of_birth` DATE NOT NULL,
                `gender` ENUM('male','female') NOT NULL,
                `national_id` VARCHAR(50) NOT NULL,
                `primary_phone` VARCHAR(30) NOT NULL,
                `phone_numbers` TEXT NULL,
                `address` TEXT,
                `parents_alive` ENUM('yes','no') DEFAULT 'no',
                `parents_status` VARCHAR(30) DEFAULT 'both_alive',
                `father_name` VARCHAR(255) NULL,
                `father_national_id` VARCHAR(20) NULL,
                `father_address` TEXT NULL,
                `father_contacts` TEXT NULL,
                `mother_name` VARCHAR(255) NULL,
                `mother_national_id` VARCHAR(20) NULL,
                `mother_address` TEXT NULL,
                `mother_contacts` TEXT NULL,
                `next_of_kin_name` VARCHAR(255) NULL,
                `next_of_kin_relationship` VARCHAR(100) NULL,
                `next_of_kin_address` TEXT NULL,
                `next_of_kin_phone` VARCHAR(255) NULL,
                `languages` VARCHAR(255) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT `fk_officer_application_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'officer_documents' => "CREATE TABLE IF NOT EXISTS `officer_documents` (
                `document_id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NOT NULL,
                `document_category` VARCHAR(50) NOT NULL,
                `file_name` VARCHAR(255) NOT NULL,
                `file_path` VARCHAR(500) NOT NULL,
                `file_type` VARCHAR(100) NULL,
                `file_size` INT NULL,
                `description` VARCHAR(255) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT `fk_officer_document_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'officer_education' => "CREATE TABLE IF NOT EXISTS `officer_education` (
                `education_id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NOT NULL,
                `education_level` VARCHAR(150) NOT NULL,
                `institution` VARCHAR(255) NULL,
                `year_completed` VARCHAR(20) NULL,
                `document_id` INT NULL,
                `document_path` VARCHAR(500) NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT `fk_officer_education_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
                CONSTRAINT `fk_officer_education_document` FOREIGN KEY (`document_id`) REFERENCES `officer_documents`(`document_id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'customers' => "CREATE TABLE IF NOT EXISTS `customers` (
                `customer_id` int NOT NULL AUTO_INCREMENT,
                `user_id` int DEFAULT NULL,
                `customer_name` varchar(100) NOT NULL,
                `national_id` varchar(50) DEFAULT NULL,
                `date_of_birth` date NOT NULL,
                `gender` enum('male','female') DEFAULT NULL,
                `phone` varchar(20) NOT NULL,
                `email` varchar(100) DEFAULT NULL,
                `address` text,
                `occupation` varchar(100) DEFAULT NULL,
                `employer` varchar(100) DEFAULT NULL,
                `monthly_income` decimal(12,2) DEFAULT NULL,
                `security` text DEFAULT NULL COMMENT 'Security/collateral item provided by the client',
                `next_of_kin_name` varchar(100) DEFAULT NULL,
                `next_of_kin_phone` varchar(20) DEFAULT NULL,
                `next_of_kin_relationship` varchar(50) DEFAULT NULL,
                `next_of_kin_address` text DEFAULT NULL,
                `is_flagged` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Flagged by admin (rejected/blocked)',
                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`customer_id`),
                UNIQUE KEY `national_id` (`national_id`),
                KEY `user_id` (`user_id`),
                KEY `phone` (`phone`),
                CONSTRAINT `fk_customer_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'loans' => "CREATE TABLE IF NOT EXISTS `loans` (
                `loan_id` int NOT NULL AUTO_INCREMENT,
                `customer_id` int NOT NULL,
                `officer_id` int DEFAULT NULL,
                `loan_amount` decimal(12,2) NOT NULL,
                `interest_rate` decimal(5,2) NOT NULL DEFAULT '10.00',
                `loan_term_months` int DEFAULT NULL,
                `loan_term_weeks` int DEFAULT NULL,
                `loan_term_type` enum('months','weeks') DEFAULT 'months',
                `purpose` varchar(255) DEFAULT NULL,
                `application_date` date NOT NULL,
                `approval_date` date DEFAULT NULL,
                `disbursement_date` date DEFAULT NULL,
                `status` enum('pending','approved','rejected','disbursed','active','completed','defaulted') DEFAULT 'pending',
                `rejection_reason` text,
                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`loan_id`),
                KEY `customer_id` (`customer_id`),
                KEY `officer_id` (`officer_id`),
                KEY `status` (`status`),
                KEY `application_date` (`application_date`),
                CONSTRAINT `fk_loan_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE CASCADE,
                CONSTRAINT `fk_loan_officer` FOREIGN KEY (`officer_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'loan_payments' => "CREATE TABLE IF NOT EXISTS `loan_payments` (
                `payment_id` int NOT NULL AUTO_INCREMENT,
                `loan_id` int NOT NULL,
                `payment_amount` decimal(12,2) NOT NULL,
                `principal_amount` decimal(12,2) NOT NULL,
                `interest_amount` decimal(12,2) NOT NULL,
                `payment_date` date NOT NULL,
                `payment_method` enum('cash','bank_transfer','mobile_money','cheque') DEFAULT 'cash',
                `transaction_reference` varchar(100) DEFAULT NULL,
                `received_by` int DEFAULT NULL,
                `notes` text,
                `overpayment` decimal(12,2) DEFAULT '0.00',
                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`payment_id`),
                KEY `loan_id` (`loan_id`),
                KEY `payment_date` (`payment_date`),
                KEY `received_by` (`received_by`),
                CONSTRAINT `fk_payment_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE,
                CONSTRAINT `fk_payment_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'loan_schedule' => "CREATE TABLE IF NOT EXISTS `loan_schedule` (
                `schedule_id` int NOT NULL AUTO_INCREMENT,
                `loan_id` int NOT NULL,
                `installment_number` int NOT NULL,
                `due_date` date NOT NULL,
                `principal_amount` decimal(12,2) NOT NULL,
                `interest_amount` decimal(12,2) NOT NULL,
                `total_amount` decimal(12,2) NOT NULL,
                `paid_amount` decimal(12,2) DEFAULT '0.00',
                `status` enum('pending','paid','overdue','partial') DEFAULT 'pending',
                `paid_date` date DEFAULT NULL,
                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`schedule_id`),
                KEY `loan_id` (`loan_id`),
                KEY `due_date` (`due_date`),
                KEY `status` (`status`),
                CONSTRAINT `fk_schedule_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'notifications' => "CREATE TABLE IF NOT EXISTS `notifications` (
                `notification_id` int NOT NULL AUTO_INCREMENT,
                `user_id` int NOT NULL,
                `title` varchar(100) NOT NULL,
                `message` text NOT NULL,
                `notification_type` enum('loan','payment','reminder','system') DEFAULT 'system',
                `is_read` tinyint(1) DEFAULT '0',
                `sender_id` int DEFAULT NULL,
                `created_by` int DEFAULT NULL,
                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`notification_id`),
                KEY `user_id` (`user_id`),
                KEY `is_read` (`is_read`),
                KEY `sender_id` (`sender_id`),
                KEY `created_by` (`created_by`),
                CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
                CONSTRAINT `fk_notification_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
                CONSTRAINT `fk_notification_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'notification_replies' => "CREATE TABLE IF NOT EXISTS `notification_replies` (
                `reply_id` int NOT NULL AUTO_INCREMENT,
                `notification_id` int NOT NULL,
                `from_user_id` int NOT NULL,
                `to_user_id` int DEFAULT NULL,
                `reply_message` text NOT NULL,
                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`reply_id`),
                KEY `notification_id` (`notification_id`),
                KEY `from_user_id` (`from_user_id`),
                KEY `to_user_id` (`to_user_id`),
                CONSTRAINT `notification_replies_ibfk_1` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`notification_id`) ON DELETE CASCADE,
                CONSTRAINT `notification_replies_ibfk_2` FOREIGN KEY (`from_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
                CONSTRAINT `notification_replies_ibfk_3` FOREIGN KEY (`to_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'password_resets' => "CREATE TABLE IF NOT EXISTS `password_resets` (
                `reset_id` int NOT NULL AUTO_INCREMENT,
                `user_id` int NOT NULL,
                `token` varchar(64) NOT NULL,
                `expires_at` datetime NOT NULL,
                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`reset_id`),
                UNIQUE KEY `token` (`token`),
                KEY `user_id` (`user_id`),
                CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'password_reset_requests' => "CREATE TABLE IF NOT EXISTS `password_reset_requests` (
                `request_id` int NOT NULL AUTO_INCREMENT,
                `user_id` int NOT NULL,
                `requested_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `approved_at` timestamp NULL DEFAULT NULL,
                `approved_by` int DEFAULT NULL,
                `status` enum('pending','approved','rejected') DEFAULT 'pending',
                `rejection_reason` text,
                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`request_id`),
                KEY `user_id` (`user_id`),
                KEY `approved_by` (`approved_by`),
                KEY `status` (`status`),
                CONSTRAINT `fk_reset_request_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
                CONSTRAINT `fk_reset_request_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'password_reset_codes' => "CREATE TABLE IF NOT EXISTS `password_reset_codes` (
                `user_id` int NOT NULL,
                `reset_code` varchar(6) NOT NULL,
                `expires_at` datetime NOT NULL,
                `created_by` int DEFAULT NULL,
                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`user_id`),
                KEY `created_by` (`created_by`),
                CONSTRAINT `fk_reset_code_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
                CONSTRAINT `fk_reset_code_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'customer_documents' => "CREATE TABLE IF NOT EXISTS `customer_documents` (
                `document_id` int NOT NULL AUTO_INCREMENT,
                `customer_id` int NOT NULL,
                `document_name` varchar(255) NOT NULL,
                `file_path` varchar(500) NOT NULL,
                `file_type` varchar(100) DEFAULT NULL,
                `file_size` int DEFAULT NULL,
                `uploaded_by` int DEFAULT NULL,
                `description` text,
                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`document_id`),
                KEY `customer_id` (`customer_id`),
                KEY `uploaded_by` (`uploaded_by`),
                CONSTRAINT `fk_document_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE CASCADE,
                CONSTRAINT `fk_document_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            'audit_log' => "CREATE TABLE IF NOT EXISTS `audit_log` (
                `log_id` int NOT NULL AUTO_INCREMENT,
                `user_id` int DEFAULT NULL,
                `action` varchar(100) NOT NULL,
                `table_name` varchar(50) DEFAULT NULL,
                `record_id` int DEFAULT NULL,
                `old_values` text,
                `new_values` text,
                `ip_address` varchar(45) DEFAULT NULL,
                `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`log_id`),
                KEY `user_id` (`user_id`),
                KEY `action` (`action`),
                KEY `created_at` (`created_at`),
                CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];

        foreach ($schemas as $table => $sql) {
            if (!isset($existing[strtolower($table)])) {
                $pdo->exec($sql);
            }
        }
    }

    /**
     * Ensure the database exists and core schema is present.
     */
    function ensureDatabaseAndSchema(PDO $pdo, string $dbname): void
    {
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$dbname`");
        ensureCoreTables($pdo);
    }
}

// For cloud deployment, you can also use a config file approach
// Uncomment and configure if using a separate config file:
/*
if (file_exists(__DIR__ . '/.env')) {
    $env = parse_ini_file(__DIR__ . '/.env');
    $host = $env['DB_HOST'] ?? $host;
    $dbname = $env['DB_NAME'] ?? $dbname;
    $username = $env['DB_USER'] ?? $username;
    $password = $env['DB_PASS'] ?? $password;
}
*/

try {
    // Use UTF8MB4 for full Unicode support
    $dsn = "mysql:host=$host;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
    ];
    
    // First connect without database to check connection
    $pdo_temp = new PDO($dsn, $username, $password, $options);
    
    // Ensure database exists and required tables are present
    try {
        ensureDatabaseAndSchema($pdo_temp, $dbname);
        $pdo = $pdo_temp;
        // Set MySQL session time_zone to match PHP/app timezone offset
        try {
            $dt = new DateTime('now', new DateTimeZone($app_tz));
            $offsetSeconds = $dt->getOffset();
            $sign = ($offsetSeconds >= 0) ? '+' : '-';
            $abs = abs($offsetSeconds);
            $hours = floor($abs / 3600);
            $minutes = floor(($abs % 3600) / 60);
            $offsetSql = sprintf("%s%02d:%02d", $sign, $hours, $minutes);
            $pdo->exec("SET time_zone = '{$offsetSql}'");
        } catch (Exception $e) {
            // Fallback to UTC if timezone setting fails
            $pdo->exec("SET time_zone = '+00:00'");
        }
    } catch (PDOException $e) {
        // Database creation/selection failed but connection works
        if (basename($_SERVER['PHP_SELF']) === 'check_database.php') {
            $pdo = $pdo_temp;
        } else {
            throw new PDOException("Database initialization failed for '$dbname'. Please check MySQL permissions or import schema manually.", 0, $e);
        }
    }
    
} catch (PDOException $e) {
    // Log error securely (don't expose credentials in production)
    error_log("Database connection failed: " . $e->getMessage());
    
    // Only die if not on check_database page
    if (basename($_SERVER['PHP_SELF']) !== 'check_database.php') {
        // User-friendly error message
        if (getenv('APP_ENV') === 'production') {
            die("Database connection failed. Please contact the administrator.");
        } else {
            die("Database connection failed: " . $e->getMessage() . "<br><br><a href='check_database.php'>Check Database Connection</a>");
        }
    }
}

// Application constants
define('APP_NAME', 'Loan Management System');
define('APP_VERSION', '1.0.0');
define('MIN_LOAN_AGE', 18); // Minimum age for loan eligibility
define('DEFAULT_INTEREST_RATE', 10.00); // Default interest rate percentage
