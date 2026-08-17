-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Feb 08, 2026 at 03:28 PM
-- Server version: 9.1.0
-- PHP Version: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `loans_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
CREATE TABLE IF NOT EXISTS `admins` (
  `admin_id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_visible` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Encrypted reversible password for admin viewing',
  `is_active` tinyint(1) DEFAULT '1',
  `can_change_password` tinyint(1) DEFAULT '0',
  `theme_preference` enum('light','dark') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'light',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `username`, `email`, `phone`, `password`, `password_visible`, `is_active`, `can_change_password`, `theme_preference`, `created_at`, `updated_at`) VALUES
(1, 'Muwanji Ronald', 'ronaldo@gmail.com', '0709247195', '$2y$10$Y7y/mMETgJd5eaa93DM/sujEUwe1CFTb1xRaS.yypE8SVOrC7AyYS', NULL, 1, 0, 'light', '2026-01-21 17:30:27', '2026-01-21 17:30:27');

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

DROP TABLE IF EXISTS `audit_log`;
CREATE TABLE IF NOT EXISTS `audit_log` (
  `log_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `action` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `table_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `record_id` int DEFAULT NULL,
  `old_values` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `new_values` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `user_id` (`user_id`),
  KEY `action` (`action`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`log_id`, `user_id`, `action`, `table_name`, `record_id`, `old_values`, `new_values`, `ip_address`, `created_at`) VALUES
(1, 1, 'Create Loan', 'loans', 25, NULL, '{\"customer_id\":16,\"amount\":200000}', '::1', '2026-01-22 09:59:36'),
(2, 1, 'Edit Customer', 'customers', 17, NULL, '{\"customer_name\":\"Shabani\"}', '::1', '2026-01-22 10:49:48'),
(3, 1, 'Approve Officer', 'users', 23, NULL, '{\"note\":\"\"}', '::1', '2026-01-22 19:03:52'),
(4, 23, 'Add Customer', 'customers', 18, NULL, '{\"customer_name\":\"Dwalo Bernard\"}', '::1', '2026-01-22 19:14:58'),
(5, 23, 'Add Customer', 'customers', 19, NULL, '{\"customer_name\":\"Namusisi Patience\"}', '::1', '2026-01-22 20:03:12'),
(6, 0, 'Contact Form Submission', 'notifications', NULL, NULL, '{\"name\":\"Kwagala Emily\",\"email\":\"emily@gmail.com\",\"phone\":\"0720247121\",\"subject\":\"Help\"}', '::1', '2026-01-23 12:57:03'),
(7, 23, 'Add Customer', 'customers', 20, NULL, '{\"customer_name\":\"Nagawa\"}', '::1', '2026-01-24 19:11:04'),
(8, 1, 'Edit Customer', 'customers', 20, NULL, '{\"customer_name\":\"Nagawa Teddi\"}', '::1', '2026-01-25 10:25:09'),
(9, 1, 'Edit Customer', 'customers', 20, NULL, '{\"customer_name\":\"Nagawa Teddi\"}', '::1', '2026-01-25 12:42:16'),
(10, 1, 'Edit Customer', 'customers', 20, NULL, '{\"customer_name\":\"Nagawa Teddi ole\"}', '::1', '2026-01-25 12:42:37'),
(11, 17, 'Add Customer', 'customers', 21, NULL, '{\"customer_name\":\"Nakajja Molly\"}', '::1', '2026-01-25 13:08:22'),
(12, 1, 'Edit Customer', 'customers', 20, NULL, '{\"customer_name\":\"Nagawa Teddi\"}', '::1', '2026-01-25 13:19:00'),
(13, 1, 'Toggle Officer Status', 'users', 17, NULL, '{\"is_active\":0}', '::1', '2026-01-29 12:23:21'),
(14, 1, 'Approve Officer', 'users', 17, NULL, '{\"note\":\"owonye\"}', '::1', '2026-01-29 12:24:43'),
(15, 1, 'Send Notification (AJAX)', 'notifications', NULL, NULL, '{\"recipient_type\":\"selected\",\"recipient_count\":1,\"title\":\"greetings\"}', '::1', '2026-02-02 10:45:43');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
CREATE TABLE IF NOT EXISTS `customers` (
  `customer_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `officer_id` int DEFAULT NULL,
  `customer_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `national_id` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('male','female') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `occupation` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employer` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `monthly_income` decimal(12,2) DEFAULT NULL,
  `security` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Security/collateral item provided by the client',
  `next_of_kin_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `next_of_kin_phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `next_of_kin_relationship` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `next_of_kin_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_flagged` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Flagged by admin (rejected/blocked)',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `national_id` (`national_id`),
  KEY `user_id` (`user_id`),
  KEY `phone` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`customer_id`, `user_id`, `officer_id`, `customer_name`, `national_id`, `date_of_birth`, `gender`, `phone`, `email`, `address`, `occupation`, `employer`, `monthly_income`, `security`, `next_of_kin_name`, `next_of_kin_phone`, `next_of_kin_relationship`, `next_of_kin_address`, `is_flagged`, `created_at`, `updated_at`, `created_by`) VALUES
(4, 4, 5, 'Marion', 'CF07156000ASC', '2007-11-30', 'female', '0780345678', 'marion@gmail.com', 'Naluvule- Wakiso', 'Student', 'Self', 400000.00, 'phone', 'Mahad', '0780247145', 'Dad', 'Naluvule- Wakiso', 0, '2025-12-02 06:56:10', '2026-01-12 14:36:12', NULL),
(6, 6, 5, 'Morris', 'CF07156111ASC', '2007-11-26', 'female', '0712345678', 'aisha@gmail.com', 'Kattwe', 'Tailor', 'Self', 200000.00, 'Machine', 'Martha', '076029999', 'Mom', 'Kattwe', 0, '2025-12-02 14:06:29', '2026-01-12 14:36:12', NULL),
(8, 9, 5, 'Martha Martha', 'CF30123445RRA', '1930-11-08', 'female', '0764779467', 'linda@gmail.com', 'Naguru', 'Governor', 'Self', 40000000.00, 'Range Rover-Vogue', 'Tendo Ashley', '0764779555', 'Mom', 'Naguru', 0, '2025-12-08 08:52:31', '2026-01-12 14:36:12', NULL),
(9, 10, 5, 'kintu Alexis', 'CM00123454BBB', '2000-01-01', 'male', '0780247888', 'alex@gmail.com', 'Kasubi', 'Driver', 'Link Bus', 850000.00, 'Phone', 'Kitatta Emmanuel', '0700308649', 'Brother', 'Kasubi', 0, '2025-12-08 09:44:24', '2026-01-12 14:36:12', NULL),
(10, 11, 5, 'Nakimbugwe Josephine', 'CF02123454ASC', '2002-06-03', 'female', '0764771111', 'josephine@gmail.com', 'Kattwe', 'Tailor', 'Self', 200000.00, 'Sewing machine', NULL, NULL, NULL, NULL, 0, '2025-12-08 09:48:17', '2026-01-12 14:36:12', NULL),
(11, 12, 5, 'Sebbi Salama', 'CF97123454ASC', '1997-02-14', 'female', '076477345', 'sebbi@gmail.com', 'Mengo', 'Teacher', 'Mengo SS', 3000000.00, 'car', NULL, NULL, NULL, NULL, 0, '2025-12-08 09:52:46', '2026-01-12 14:36:12', NULL),
(12, 13, 5, 'Muwanji Ronald Bawande', 'CM03123445RRA', '2003-12-10', 'male', '0780247190', 'ronaldscofil@gmail.com', 'Naluvule- Wakiso', 'Student', 'Self', 400000.00, 'car', 'Mahad', '0780247198', 'Mom', 'Naluvule- Wakiso', 0, '2025-12-20 12:40:26', '2026-01-12 14:36:12', NULL),
(13, 14, 5, 'Mulindwa Joseph', 'CM03123445TTT', '2003-06-10', 'male', '0780247124', 'scofild@gmail.com', 'Naluvule- Wakiso', 'Boda Boda', 'Self', 400000.00, 'goat', 'Mahad', '0780245555', 'Mom', 'Naluvule- Wakiso', 0, '2025-12-20 13:16:47', '2026-01-12 14:36:12', NULL),
(14, 15, 5, 'Musoke', 'CM0012345QWRT', '2000-07-11', 'male', '0780241111', 'bobm@gmail.com', 'Kattwe', 'Teacher', 'Goodtimes Kawaala', 450000.00, 'Phone', 'Catherine', '0760222222', 'Sister', 'Kattwe', 0, '2026-01-04 12:55:06', '2026-01-12 14:36:12', NULL),
(15, 18, 4, 'Mash', 'CM08123454BBB', '2008-01-01', 'male', '0760241111', 'mash@gmail.com', 'Katwe', 'Teacher', 'Goodtimes Kawaala', 450000.00, 'Phone super star', 'Catherine', '0760225622', 'Sister', 'Katwe', 0, '2026-01-12 13:50:23', '2026-01-12 14:40:44', NULL),
(16, 19, 17, 'Mash Little', 'CM07123454BBB', '2007-01-01', 'male', '0760441111', 'mashie@gmail.com', 'Naluvule- Wakiso', 'Teacher', 'Goodtimes Kawaala', 450000.00, 'phone', 'Catherine', '0760525622', 'Sister', 'Naluvule- Wakiso', 0, '2026-01-13 12:38:50', '2026-01-22 09:59:36', NULL),
(17, 20, 17, 'Shabani', 'CM07123454BAB', '2007-01-01', 'male', '0730241111', 'shaban@gmail.com', 'Kattwe', 'Teacher', 'Goodtimes Kawaala', 450000.00, 'wweeg', 'Catherine', '0760125122', 'Sister', 'Kattwe', 0, '2026-01-13 13:35:29', '2026-01-22 10:49:48', NULL),
(18, 24, 23, 'Dwalo Bernard', 'CM001234549009', '2000-02-17', 'male', '0760125321', 'dwalo@gmail.com', 'Kiggo', 'Teacher', 'Goodtimes Kawaala', 450000.00, 'Car', 'Mahad', '0780247741', 'Brother', 'Naluvule- Wakiso', 0, '2026-01-22 19:14:58', '2026-01-22 19:14:58', NULL),
(19, NULL, 23, 'Namusisi Patience', 'CF00123454123', '2001-12-05', 'female', '0760125124', '', 'Kattwe', 'HM', 'Goodtimes Kawaala', 450000.00, 'car', 'Mahad', '0780247000', 'Uncle', 'Naluvule- Wakiso', 0, '2026-01-22 20:03:12', '2026-01-22 20:03:12', NULL),
(20, 25, 23, 'Nagawa Teddi', '', '2008-01-01', 'female', '0760247079', 'nagawa1@gmail.com', 'Naluvule- Wakiso', 'Thief', 'self', 245000.00, 'cars', '', '', '', '', 0, '2026-01-24 19:11:04', '2026-01-25 13:19:00', NULL),
(21, 26, 17, 'Nakajja Molly', 'CF05156999ASC', '2000-01-05', 'female', '0760247011', 'nakajja@gmail.com', 'Naluvule- Wakiso', 'none', 'self', 245000.00, 'houses', NULL, NULL, NULL, NULL, 0, '2026-01-25 13:08:22', '2026-01-25 13:08:22', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `customer_documents`
--

DROP TABLE IF EXISTS `customer_documents`;
CREATE TABLE IF NOT EXISTS `customer_documents` (
  `document_id` int NOT NULL AUTO_INCREMENT,
  `customer_id` int NOT NULL,
  `document_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_size` int DEFAULT NULL,
  `uploaded_by` int DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`document_id`),
  KEY `customer_id` (`customer_id`),
  KEY `uploaded_by` (`uploaded_by`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_documents`
--

INSERT INTO `customer_documents` (`document_id`, `customer_id`, `document_name`, `file_path`, `file_type`, `file_size`, `uploaded_by`, `description`, `created_at`) VALUES
(3, 4, 'IMG-20250525-WA0067.jpg', 'uploads/customers/4/doc_692e8d8a19b1d6.17897613.jpg', 'image/jpeg', 60285, 1, 'Thats me', '2025-12-02 06:56:10'),
(7, 8, 'Screenshot 2025-08-13 133006.png', 'uploads/customers/8/doc_693691cfd81118.10346953.png', 'image/png', 46181, 1, 'my toppie', '2025-12-08 08:52:31'),
(8, 9, 'IMG-20250525-WA0067.jpg', 'uploads/customers/9/doc_69369df879bc86.07139735.jpg', 'image/jpeg', 60285, 1, 'Thats me', '2025-12-08 09:44:24'),
(9, 10, 'IMG-20250525-WA0113.jpg', 'uploads/customers/10/doc_69369ee1b11a89.32433334.jpg', 'image/jpeg', 91055, 1, '', '2025-12-08 09:48:17'),
(10, 11, 'IMG-20250525-WA0142.jpg', 'uploads/customers/11/doc_69369fee529ff4.06255174.jpg', 'image/jpeg', 63748, 1, '', '2025-12-08 09:52:46'),
(11, 14, 'Picture1.png', 'uploads/customers/14/doc_695a632ab244f0.31161085.png', 'image/png', 39675, 3, '', '2026-01-04 12:55:06'),
(12, 14, 'JS Badge-1.png', 'uploads/customers/14/doc_695a65a76dcb11.67881692.png', 'image/png', 64246, 1, '', '2026-01-04 13:05:43'),
(13, 15, 'Screenshot 2025-12-15 104340.png', 'uploads/customers/15/doc_6964fc1fc4bbe7.58587738.png', 'image/png', 1066101, 17, '', '2026-01-12 13:50:23'),
(14, 16, 'JS Badge-1.png', 'uploads/customers/16/doc_69663cda707db3.00802599.png', 'image/png', 64246, 17, '', '2026-01-13 12:38:50'),
(15, 17, 'JS Badge-2.png', 'uploads/customers/17/doc_69664a2121d4c2.53654840.png', 'image/png', 92208, 17, '', '2026-01-13 13:35:29'),
(16, 18, 'Final Group Documentation.pdf', 'uploads/customers/18/doc_69727732815964.19322374.pdf', 'application/pdf', 1137381, 23, '', '2026-01-22 19:14:58'),
(17, 19, 'Final Group Documentation.pdf', 'uploads/customers/19/doc_69728280f2beb0.37935177.pdf', 'application/pdf', 1137381, 23, 'i also dont know', '2026-01-22 20:03:12'),
(18, 20, 'Picture1.png', 'uploads/customers/20/doc_69751948747810.02089539.png', 'image/png', 39675, 23, 'my logo', '2026-01-24 19:11:04'),
(19, 21, 'Picture1.png', 'uploads/customers/21/doc_697615c6f20216.48898643.png', 'image/png', 39675, 17, 'my houses...', '2026-01-25 13:08:22');

-- --------------------------------------------------------

--
-- Table structure for table `followup_history`
--

DROP TABLE IF EXISTS `followup_history`;
CREATE TABLE IF NOT EXISTS `followup_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tenant_id` int NOT NULL,
  `follow_up_date` date NOT NULL,
  `recorded_by` int DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `follow_ups`
--

DROP TABLE IF EXISTS `follow_ups`;
CREATE TABLE IF NOT EXISTS `follow_ups` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tenant_id` int NOT NULL,
  `follow_up_date` date NOT NULL,
  `type` varchar(50) DEFAULT 'requested',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `follow_up_date` (`follow_up_date`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `follow_ups`
--

INSERT INTO `follow_ups` (`id`, `tenant_id`, `follow_up_date`, `type`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-01-31', 'requested', '2026-02-01 11:56:57', '2026-02-01 11:56:57'),
(2, 1, '2026-02-05', 'requested', '2026-02-07 16:55:02', '2026-02-07 16:55:02');

-- --------------------------------------------------------

--
-- Table structure for table `form_fees`
--

DROP TABLE IF EXISTS `form_fees`;
CREATE TABLE IF NOT EXISTS `form_fees` (
  `fee_id` int NOT NULL AUTO_INCREMENT,
  `loan_id` int NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `is_collected` tinyint(1) NOT NULL DEFAULT '0',
  `collected_at` datetime DEFAULT NULL,
  `collected_by` int DEFAULT NULL,
  `payment_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`fee_id`),
  KEY `loan_id` (`loan_id`),
  KEY `is_collected` (`is_collected`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `form_fees`
--

INSERT INTO `form_fees` (`fee_id`, `loan_id`, `amount`, `is_collected`, `collected_at`, `collected_by`, `payment_id`, `created_at`) VALUES
(1, 7, 10000.00, 1, '2025-12-02 14:02:00', 3, 12, '2025-12-02 14:02:00'),
(2, 9, 10000.00, 1, '2025-12-02 14:19:20', 3, 13, '2025-12-02 14:06:41'),
(3, 10, 20000.00, 1, '2025-12-03 06:56:33', 1, 15, '2025-12-03 06:55:25'),
(4, 11, 10000.00, 1, '2025-12-08 08:53:06', 1, 17, '2025-12-08 08:52:49'),
(5, 12, 10000.00, 1, '2025-12-19 22:36:51', 1, 26, '2025-12-08 09:45:04'),
(6, 15, 10000.00, 1, '2025-12-18 09:41:31', 1, 22, '2025-12-18 06:40:47'),
(7, 16, 20000.00, 1, '2025-12-18 23:35:03', 1, 23, '2025-12-18 20:34:37'),
(8, 20, 20000.00, 1, '2026-01-04 16:04:05', 1, 35, '2026-01-04 13:04:05'),
(9, 21, 10000.00, 1, '2026-01-04 16:05:59', 1, 36, '2026-01-04 13:05:59'),
(10, 22, 20000.00, 1, '2026-01-12 17:04:47', 1, 38, '2026-01-12 14:04:47'),
(11, 23, 20000.00, 1, '2026-01-13 15:40:53', 1, 39, '2026-01-13 12:40:53'),
(12, 27, 20000.00, 1, '2026-01-22 23:06:55', 23, 45, '2026-01-22 20:06:55'),
(13, 26, 10000.00, 1, '2026-01-23 01:11:17', 1, 46, '2026-01-22 22:11:17'),
(14, 14, 20000.00, 1, '2026-01-24 16:44:55', 1, 53, '2026-01-24 13:44:55'),
(15, 28, 20000.00, 1, '2026-01-24 22:31:19', 1, 54, '2026-01-24 19:31:19'),
(16, 18, 20000.00, 1, '2026-01-25 14:55:58', 1, 55, '2026-01-25 11:55:58'),
(17, 29, 10000.00, 1, '2026-01-25 16:10:45', 17, 56, '2026-01-25 13:10:45');

-- --------------------------------------------------------

--
-- Table structure for table `leases`
--

DROP TABLE IF EXISTS `leases`;
CREATE TABLE IF NOT EXISTS `leases` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tenant_id` int NOT NULL,
  `unit_id` int NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `deposit_held` decimal(10,2) DEFAULT '0.00',
  `agreed_rent` decimal(10,2) DEFAULT '0.00',
  `is_active` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `unit_id` (`unit_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `leases`
--

INSERT INTO `leases` (`id`, `tenant_id`, `unit_id`, `start_date`, `end_date`, `deposit_held`, `agreed_rent`, `is_active`) VALUES
(1, 1, 1, '2024-01-01', NULL, 0.00, 500000.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `loans`
--

DROP TABLE IF EXISTS `loans`;
CREATE TABLE IF NOT EXISTS `loans` (
  `loan_id` int NOT NULL AUTO_INCREMENT,
  `customer_id` int NOT NULL,
  `officer_id` int DEFAULT NULL,
  `loan_amount` decimal(12,2) NOT NULL,
  `interest_rate` decimal(5,2) NOT NULL DEFAULT '10.00',
  `loan_term_months` int DEFAULT NULL,
  `loan_term_weeks` int DEFAULT NULL,
  `loan_term_type` enum('months','weeks') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'months',
  `purpose` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `application_date` date NOT NULL,
  `approval_date` date DEFAULT NULL,
  `disbursement_date` date DEFAULT NULL,
  `payback_date` date DEFAULT NULL,
  `status` enum('pending','approved','rejected','disbursed','active','completed','overdue') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `rejection_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `loan_comment` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`loan_id`),
  KEY `customer_id` (`customer_id`),
  KEY `officer_id` (`officer_id`),
  KEY `status` (`status`),
  KEY `application_date` (`application_date`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loans`
--

INSERT INTO `loans` (`loan_id`, `customer_id`, `officer_id`, `loan_amount`, `interest_rate`, `loan_term_months`, `loan_term_weeks`, `loan_term_type`, `purpose`, `application_date`, `approval_date`, `disbursement_date`, `payback_date`, `status`, `rejection_reason`, `created_at`, `updated_at`, `loan_comment`) VALUES
(7, 4, 3, 200000.00, 20.00, 1, NULL, 'months', 'fees', '2025-12-02', '2025-12-02', '2025-12-02', '2026-01-02', 'completed', NULL, '2025-12-02 06:56:10', '2026-01-24 18:54:50', NULL),
(9, 6, 5, 200000.00, 20.00, NULL, 1, 'weeks', 'Capital', '2025-12-02', '2025-12-02', '2025-12-02', '2025-12-09', 'completed', NULL, '2025-12-02 14:06:29', '2026-01-24 18:55:04', NULL),
(11, 8, 5, 1500.00, 80.00, 3, NULL, 'months', 'Pill', '2025-12-08', '2025-12-08', '2025-12-08', '2026-03-08', 'completed', NULL, '2025-12-08 08:52:31', '2026-01-24 18:54:50', NULL),
(12, 9, 5, 250000.00, 15.00, 2, NULL, 'months', 'school fees', '2025-12-08', '2025-12-08', '2025-12-08', '2026-02-08', 'completed', NULL, '2025-12-08 09:44:24', '2026-01-24 18:54:50', NULL),
(13, 10, 5, 150000.00, 10.00, 1, NULL, 'months', 'Capital', '2025-12-08', NULL, NULL, NULL, 'overdue', 'Not approved', '2025-12-08 09:48:17', '2026-01-13 13:33:12', NULL),
(14, 11, 5, 1000000.00, 20.00, 3, NULL, 'months', 'Medical fees', '2025-12-08', NULL, NULL, NULL, 'overdue', 'Not approved', '2025-12-08 09:52:46', '2026-01-13 13:33:12', NULL),
(15, 11, 5, 100000.00, 10.00, 2, NULL, 'months', '', '2025-12-18', '2025-12-18', '2025-12-18', '2026-02-18', 'completed', NULL, '2025-12-18 06:39:59', '2026-01-24 18:54:50', NULL),
(16, 11, 5, 1200000.00, 10.00, 2, NULL, 'months', '', '2025-12-18', '2025-12-18', '2025-12-18', '2026-02-18', 'completed', NULL, '2025-12-18 20:33:52', '2026-01-24 18:54:50', NULL),
(17, 12, 5, 1000000.00, 10.00, 1, NULL, 'months', 'tuition', '2025-12-20', '2025-12-20', NULL, NULL, 'overdue', NULL, '2025-12-20 12:40:26', '2026-01-21 17:30:33', NULL),
(18, 13, 5, 1000000.00, 10.00, 1, NULL, 'months', '', '2025-12-20', '2025-12-20', NULL, NULL, 'overdue', NULL, '2025-12-20 13:16:47', '2026-01-21 17:30:33', NULL),
(20, 14, 5, 1000000.00, 15.00, NULL, 2, 'weeks', 'Salary loan', '2026-01-04', '2026-01-04', NULL, NULL, 'overdue', NULL, '2026-01-04 12:55:06', '2026-01-27 10:12:37', NULL),
(21, 14, 5, 100000.00, 10.00, NULL, 1, 'weeks', '', '2026-01-04', '2026-01-04', NULL, NULL, 'completed', NULL, '2026-01-04 13:05:43', '2026-01-13 13:33:12', NULL),
(22, 15, 17, 1000000.00, 10.00, NULL, 1, 'weeks', 'Capital', '2026-01-12', '2026-01-12', NULL, NULL, 'overdue', NULL, '2026-01-12 13:50:23', '2026-01-23 10:04:01', NULL),
(23, 16, 17, 1000000.00, 15.00, 3, NULL, 'months', 'Capital', '2026-01-13', '2026-01-13', NULL, NULL, 'active', NULL, '2026-01-13 12:38:50', '2026-01-24 15:15:07', NULL),
(24, 17, 17, 1000000.00, 10.00, 3, NULL, 'months', 'weee', '2026-01-13', NULL, NULL, NULL, 'rejected', 'Not specified', '2026-01-13 13:35:29', '2026-01-13 13:39:00', NULL),
(25, 16, 1, 200000.00, 10.00, NULL, 2, 'weeks', '', '2026-01-22', NULL, NULL, NULL, 'overdue', 'Not specified', '2026-01-22 09:59:36', '2026-01-31 07:37:50', NULL),
(26, 18, 23, 200000.00, 10.00, NULL, 1, 'weeks', '', '2026-01-22', '2026-01-22', NULL, NULL, 'active', NULL, '2026-01-22 19:14:58', '2026-01-23 17:35:30', NULL),
(27, 19, 23, 750000.00, 15.00, NULL, 1, 'weeks', 'idk', '2026-01-22', '2026-01-22', NULL, NULL, 'active', NULL, '2026-01-22 20:03:12', '2026-01-24 15:05:50', NULL),
(28, 20, 1, 1000000.00, 15.00, NULL, 1, 'weeks', '', '2026-01-24', '2026-01-24', NULL, NULL, 'completed', NULL, '2026-01-24 19:11:04', '2026-01-25 13:14:14', NULL),
(29, 21, 1, 450000.00, 20.00, 2, NULL, 'months', 'we&#039;ll see', '2026-01-25', '2026-01-25', NULL, NULL, 'active', NULL, '2026-01-25 13:08:22', '2026-01-25 13:09:38', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `loan_officer_access`
--

DROP TABLE IF EXISTS `loan_officer_access`;
CREATE TABLE IF NOT EXISTS `loan_officer_access` (
  `id` int NOT NULL AUTO_INCREMENT,
  `loan_id` int NOT NULL,
  `officer_id` int NOT NULL,
  `granted_by` int DEFAULT NULL,
  `granted_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `loan_officer_unique` (`loan_id`,`officer_id`),
  KEY `fk_loa_officer` (`officer_id`),
  KEY `fk_loa_granted_by` (`granted_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loan_payments`
--

DROP TABLE IF EXISTS `loan_payments`;
CREATE TABLE IF NOT EXISTS `loan_payments` (
  `payment_id` int NOT NULL AUTO_INCREMENT,
  `loan_id` int NOT NULL,
  `payment_amount` decimal(12,2) NOT NULL,
  `principal_amount` decimal(12,2) NOT NULL,
  `interest_amount` decimal(12,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` enum('cash','bank_transfer','mobile_money','cheque') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'cash',
  `transaction_reference` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `received_by` int DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `overpayment` decimal(12,2) DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`payment_id`),
  KEY `loan_id` (`loan_id`),
  KEY `payment_date` (`payment_date`),
  KEY `received_by` (`received_by`)
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loan_payments`
--

INSERT INTO `loan_payments` (`payment_id`, `loan_id`, `payment_amount`, `principal_amount`, `interest_amount`, `payment_date`, `payment_method`, `transaction_reference`, `received_by`, `notes`, `overpayment`, `created_at`) VALUES
(2, 7, 10000.00, 9090.91, 909.09, '2025-12-02', 'mobile_money', '', 3, 'form ', 0.00, '2025-12-02 12:39:47'),
(3, 7, 10000.00, 9090.91, 909.09, '2025-12-02', '', '', 3, 'form ', 0.00, '2025-12-02 12:52:19'),
(4, 7, 10000.00, 0.00, 0.00, '2025-12-02', 'cash', '', 1, 'form ', 0.00, '2025-12-02 13:51:40'),
(5, 7, 10000.00, 0.00, 0.00, '2025-12-02', 'cash', '', 1, 'form ', 0.00, '2025-12-02 13:51:45'),
(6, 7, 10000.00, 0.00, 0.00, '2025-12-02', 'cash', '', 1, 'form ', 0.00, '2025-12-02 13:53:58'),
(7, 7, 10000.00, 0.00, 0.00, '2025-12-02', 'cash', '', 1, 'form ', 0.00, '2025-12-02 13:54:02'),
(8, 7, 10000.00, 0.00, 0.00, '2025-12-02', 'cash', '', 1, 'form ', 0.00, '2025-12-02 13:54:10'),
(9, 7, 10000.00, 0.00, 0.00, '2025-12-02', 'cash', '', 1, 'form ', 0.00, '2025-12-02 13:56:43'),
(10, 7, 10000.00, 0.00, 0.00, '2025-12-02', 'cash', '', 1, 'form ', 0.00, '2025-12-02 13:56:47'),
(11, 7, 10000.00, 0.00, 0.00, '2025-12-02', 'mobile_money', '', 3, 'form ', 0.00, '2025-12-02 13:59:43'),
(12, 7, 10000.00, 0.00, 0.00, '2025-12-02', 'mobile_money', '', 3, 'form ', 0.00, '2025-12-02 14:02:00'),
(13, 9, 10000.00, 0.00, 0.00, '2025-12-02', 'bank_transfer', '', 3, 'form ', 0.00, '2025-12-02 14:19:20'),
(14, 9, 150000.00, 136363.64, 13636.36, '2025-12-03', 'cash', '', 1, 'tried bambi', 0.00, '2025-12-03 06:47:31'),
(16, 9, 50000.00, 45454.55, 4545.45, '2025-12-08', 'cash', '', 3, '', 0.00, '2025-12-08 07:30:37'),
(17, 11, 10000.00, 0.00, 0.00, '2025-12-08', 'bank_transfer', '', 1, 'form ', 0.00, '2025-12-08 08:53:06'),
(18, 11, 2550.00, 750.00, 1800.00, '2025-12-08', 'cash', '', 1, '', 0.00, '2025-12-08 08:53:59'),
(19, 12, 250000.00, 192307.69, 57692.31, '2025-12-08', 'cash', '', 3, '', 0.00, '2025-12-08 09:57:52'),
(20, 7, 180000.00, 163636.36, 16363.64, '2025-12-08', 'cash', '', 3, '', 0.00, '2025-12-08 09:58:19'),
(21, 11, 2550.00, 750.00, 1800.00, '2025-12-17', 'cash', '', 1, '', 0.00, '2025-12-17 20:04:56'),
(22, 15, 10000.00, 0.00, 0.00, '2025-12-18', 'bank_transfer', '', 1, 'form ', 0.00, '2025-12-18 06:41:31'),
(23, 16, 20000.00, 0.00, 0.00, '2025-12-18', 'bank_transfer', '', 1, 'form ', 0.00, '2025-12-18 20:35:03'),
(24, 16, 1440000.00, 1200000.00, 240000.00, '2025-12-18', 'cash', '', 1, '', 0.00, '2025-12-18 20:45:09'),
(25, 7, 20000.00, 18181.82, 1818.18, '2025-12-18', 'cash', '', 3, 'well', 0.00, '2025-12-18 20:50:56'),
(26, 12, 10000.00, 0.00, 0.00, '2025-12-19', 'bank_transfer', '', 1, 'form ', 0.00, '2025-12-19 19:36:51'),
(27, 15, 120000.00, 100000.00, 20000.00, '2025-12-20', 'cash', '', 3, '', 0.00, '2025-12-20 08:35:26'),
(28, 9, 5000.00, 4545.45, 454.55, '2025-12-20', 'cash', '', 3, '', 0.00, '2025-12-20 12:02:02'),
(29, 9, 10000.00, 9090.91, 909.09, '2025-12-21', 'bank_transfer', '', 1, '', 0.00, '2025-12-21 12:33:24'),
(30, 12, 20000.00, 15384.62, 4615.38, '2025-12-21', 'cheque', '', 3, '', 0.00, '2025-12-21 12:44:58'),
(31, 12, 55000.00, 42307.69, 12692.31, '2026-01-02', 'mobile_money', '', 1, 'Well paid...', 0.00, '2026-01-02 13:01:05'),
(32, 18, 250000.00, 219298.25, 30701.75, '2026-01-02', 'cash', '', 3, '', 0.00, '2026-01-02 13:03:37'),
(33, 17, 200000.00, 166666.67, 33333.33, '2026-01-03', 'cash', '', 3, '', 0.00, '2026-01-03 15:33:02'),
(34, 17, 200000.00, 166666.67, 33333.33, '2026-01-03', 'cash', '', 3, '', 0.00, '2026-01-03 15:34:02'),
(35, 20, 20000.00, 0.00, 0.00, '2026-01-04', 'mobile_money', '', 1, 'form ', 0.00, '2026-01-04 13:04:05'),
(36, 21, 10000.00, 0.00, 0.00, '2026-01-04', 'bank_transfer', '', 1, 'form ', 0.00, '2026-01-04 13:05:59'),
(37, 21, 110000.00, 100000.00, 10000.00, '2026-01-04', 'cash', '', 1, '', 0.00, '2026-01-04 13:06:58'),
(38, 22, 20000.00, 0.00, 0.00, '2026-01-12', 'cash', '', 1, 'form ', 0.00, '2026-01-12 14:04:47'),
(39, 23, 20000.00, 0.00, 0.00, '2026-01-13', 'mobile_money', '', 1, 'form ', 0.00, '2026-01-13 12:40:53'),
(40, 23, 500000.00, 384615.38, 115384.62, '2026-01-13', 'cash', '', 17, '', 0.00, '2026-01-13 13:41:23'),
(41, 9, 5000.00, 4545.45, 454.55, '2026-01-20', 'cash', '', 1, '', 0.00, '2026-01-20 10:45:26'),
(42, 23, 400000.00, 307692.31, 92307.69, '2026-01-20', 'cash', '', 3, '', 0.00, '2026-01-20 12:04:35'),
(43, 23, 10000.00, 7692.31, 2307.69, '2026-01-22', 'bank_transfer', '', 17, '', 0.00, '2026-01-22 09:56:23'),
(44, 17, 200000.00, 181818.18, 18181.82, '2026-01-26', 'cheque', '', 3, '', 0.00, '2026-01-22 10:46:58'),
(45, 27, 20000.00, 0.00, 0.00, '2026-01-22', 'cash', '', 23, 'form ', 0.00, '2026-01-22 20:06:55'),
(46, 26, 10000.00, 0.00, 0.00, '2026-01-23', 'bank_transfer', '', 1, 'form ', 0.00, '2026-01-22 22:11:17'),
(47, 26, 200000.00, 175438.60, 24561.40, '2026-01-23', 'cash', '', 23, '', 0.00, '2026-01-22 23:35:02'),
(48, 27, 130000.00, 0.00, 0.00, '2026-01-24', 'bank_transfer', 'i dont have it', 23, 'it was hard | Advance/Overpayment', 130000.00, '2026-01-24 09:23:39'),
(49, 23, 90000.00, 69230.77, 20769.23, '2026-01-24', 'cash', '', 17, '', 0.00, '2026-01-24 10:32:07'),
(50, 27, 70000.00, 0.00, 0.00, '2026-01-24', 'cash', '', 23, 'Advance/Overpayment', 70000.00, '2026-01-24 10:40:00'),
(51, 23, 100000.00, 76923.08, 23076.92, '2026-01-24', 'cash', '', 17, '', 0.00, '2026-01-24 12:44:02'),
(52, 22, 100000.00, 90909.09, 9090.91, '2026-01-24', 'cash', '', 17, '', 0.00, '2026-01-24 12:45:17'),
(53, 14, 20000.00, 0.00, 0.00, '2026-01-24', 'bank_transfer', '', 1, 'form ', 0.00, '2026-01-24 13:44:55'),
(54, 28, 20000.00, 0.00, 0.00, '2026-01-24', 'cash', '', 1, 'form ', 0.00, '2026-01-24 19:31:19'),
(55, 18, 20000.00, 0.00, 0.00, '2026-01-25', 'bank_transfer', '', 1, 'form ', 0.00, '2026-01-25 11:55:58'),
(56, 29, 10000.00, 0.00, 0.00, '2026-01-25', '', '', 17, 'form ', 0.00, '2026-01-25 13:10:45'),
(57, 28, 1150000.00, 1000000.00, 150000.00, '2026-01-25', 'cash', '', 23, '', 0.00, '2026-01-25 13:14:14'),
(58, 29, 100000.00, 71428.57, 28571.43, '2026-01-29', 'cash', '', 1, '', 0.00, '2026-01-30 09:17:55'),
(59, 29, 100000.00, 71428.57, 28571.43, '2026-01-28', 'bank_transfer', '', 17, '', 0.00, '2026-01-30 09:19:33'),
(60, 14, 500000.00, 312500.00, 187500.00, '2026-02-05', 'cash', '', 1, '', 0.00, '2026-02-07 16:18:09'),
(61, 29, 30000.00, 21428.57, 8571.43, '2026-02-08', 'cash', '', 17, '', 0.00, '2026-02-08 09:05:29'),
(62, 25, 40000.00, 33333.33, 6666.67, '2026-02-06', 'cash', '', 17, '', 0.00, '2026-02-08 09:05:43');

-- --------------------------------------------------------

--
-- Table structure for table `loan_schedule`
--

DROP TABLE IF EXISTS `loan_schedule`;
CREATE TABLE IF NOT EXISTS `loan_schedule` (
  `schedule_id` int NOT NULL AUTO_INCREMENT,
  `loan_id` int NOT NULL,
  `installment_number` int NOT NULL,
  `due_date` date NOT NULL,
  `principal_amount` decimal(12,2) NOT NULL,
  `interest_amount` decimal(12,2) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `paid_amount` decimal(12,2) DEFAULT '0.00',
  `status` enum('pending','paid','overdue','partial') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `paid_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`schedule_id`),
  KEY `loan_id` (`loan_id`),
  KEY `due_date` (`due_date`),
  KEY `status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=76 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loan_schedule`
--

INSERT INTO `loan_schedule` (`schedule_id`, `loan_id`, `installment_number`, `due_date`, `principal_amount`, `interest_amount`, `total_amount`, `paid_amount`, `status`, `paid_date`, `created_at`) VALUES
(6, 7, 1, '2026-01-02', 200000.00, 20000.00, 220000.00, 220000.00, 'paid', '2025-12-18', '2025-12-02 06:56:10'),
(8, 9, 1, '2025-12-09', 200000.00, 20000.00, 220000.00, 220000.00, 'paid', '2026-01-20', '2025-12-02 14:06:29'),
(11, 11, 1, '2026-01-08', 500.00, 1200.00, 1700.00, 1700.00, 'paid', '2025-12-08', '2025-12-08 08:52:31'),
(12, 11, 2, '2026-02-08', 500.00, 1200.00, 1700.00, 1700.00, 'paid', '2025-12-17', '2025-12-08 08:52:31'),
(13, 11, 3, '2026-03-08', 500.00, 1200.00, 1700.00, 1700.00, 'paid', '2025-12-17', '2025-12-08 08:52:31'),
(14, 12, 1, '2026-01-08', 125000.00, 37500.00, 162500.00, 162500.00, 'paid', '2025-12-08', '2025-12-08 09:44:24'),
(15, 12, 2, '2026-02-08', 125000.00, 37500.00, 162500.00, 162500.00, 'paid', '2026-01-02', '2025-12-08 09:44:24'),
(16, 13, 1, '2026-01-08', 150000.00, 15000.00, 165000.00, 0.00, 'overdue', NULL, '2025-12-08 09:48:17'),
(17, 14, 1, '2026-01-08', 333333.33, 200000.00, 533333.33, 500000.00, 'overdue', NULL, '2025-12-08 09:52:46'),
(18, 14, 2, '2026-02-08', 333333.33, 200000.00, 533333.33, 0.00, 'pending', NULL, '2025-12-08 09:52:46'),
(19, 14, 3, '2026-03-08', 333333.33, 200000.00, 533333.33, 0.00, 'pending', NULL, '2025-12-08 09:52:46'),
(20, 15, 1, '2026-01-18', 50000.00, 10000.00, 60000.00, 60000.00, 'paid', '2025-12-20', '2025-12-18 06:39:59'),
(21, 15, 2, '2026-02-18', 50000.00, 10000.00, 60000.00, 60000.00, 'paid', '2025-12-20', '2025-12-18 06:39:59'),
(22, 16, 1, '2026-01-18', 600000.00, 120000.00, 720000.00, 720000.00, 'paid', '2025-12-18', '2025-12-18 20:33:52'),
(23, 16, 2, '2026-02-18', 600000.00, 120000.00, 720000.00, 720000.00, 'paid', '2025-12-18', '2025-12-18 20:33:52'),
(30, 18, 1, '2026-01-20', 1000000.00, 100000.00, 1100000.00, 0.00, 'overdue', NULL, '2026-01-03 15:48:25'),
(31, 17, 1, '2026-01-20', 1000000.00, 100000.00, 1100000.00, 200000.00, 'overdue', NULL, '2026-01-03 16:04:23'),
(34, 21, 1, '2026-01-11', 100000.00, 10000.00, 110000.00, 110000.00, 'paid', '2026-01-04', '2026-01-04 13:05:43'),
(35, 22, 1, '2026-01-19', 1000000.00, 100000.00, 1100000.00, 100000.00, 'overdue', NULL, '2026-01-12 13:50:23'),
(42, 24, 1, '2026-02-13', 333333.33, 100000.00, 433333.33, 0.00, 'pending', NULL, '2026-01-20 10:30:16'),
(43, 24, 2, '2026-03-13', 333333.33, 100000.00, 433333.33, 0.00, 'pending', NULL, '2026-01-20 10:30:16'),
(44, 24, 3, '2026-04-13', 333333.33, 100000.00, 433333.33, 0.00, 'pending', NULL, '2026-01-20 10:30:16'),
(45, 25, 1, '2026-01-29', 100000.00, 20000.00, 120000.00, 40000.00, 'overdue', NULL, '2026-01-22 09:59:36'),
(46, 25, 2, '2026-02-05', 100000.00, 20000.00, 120000.00, 0.00, 'overdue', NULL, '2026-01-22 09:59:36'),
(61, 23, 1, '2026-02-13', 333333.33, 150000.00, 483333.33, 0.00, 'pending', NULL, '2026-01-24 15:15:07'),
(62, 23, 2, '2026-03-13', 333333.33, 150000.00, 483333.33, 0.00, 'pending', NULL, '2026-01-24 15:15:07'),
(63, 23, 3, '2026-04-13', 333333.33, 150000.00, 483333.33, 0.00, 'pending', NULL, '2026-01-24 15:15:07'),
(69, 28, 1, '2026-01-31', 1000000.00, 150000.00, 1150000.00, 1150000.00, 'paid', '2026-01-25', '2026-01-25 11:48:06'),
(70, 29, 1, '2026-02-25', 225000.00, 90000.00, 315000.00, 230000.00, 'partial', NULL, '2026-01-25 13:08:22'),
(71, 29, 2, '2026-03-25', 225000.00, 90000.00, 315000.00, 0.00, 'pending', NULL, '2026-01-25 13:08:22'),
(74, 20, 1, '2026-01-11', 500000.00, 150000.00, 650000.00, 0.00, 'overdue', NULL, '2026-01-27 10:12:37'),
(75, 20, 2, '2026-01-18', 500000.00, 150000.00, 650000.00, 0.00, 'overdue', NULL, '2026-01-27 10:12:37');

-- --------------------------------------------------------

--
-- Table structure for table `manual_fines`
--

DROP TABLE IF EXISTS `manual_fines`;
CREATE TABLE IF NOT EXISTS `manual_fines` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tenant_id` int NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `fine_date` date NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `tenant_id` (`tenant_id`),
  KEY `fine_date` (`fine_date`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `manual_fines`
--

INSERT INTO `manual_fines` (`id`, `tenant_id`, `amount`, `fine_date`, `reason`, `created_at`) VALUES
(1, 1, 20000.00, '2026-02-10', 'Automated Late Fee', '2026-02-01 11:58:06');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `notification_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `title` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `notification_type` enum('loan','payment','reminder','system') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'system',
  `is_read` tinyint(1) DEFAULT '0',
  `sender_id` int DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `related_table` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `related_id` int DEFAULT NULL,
  PRIMARY KEY (`notification_id`),
  KEY `user_id` (`user_id`),
  KEY `is_read` (`is_read`),
  KEY `sender_id` (`sender_id`),
  KEY `created_by` (`created_by`)
) ENGINE=InnoDB AUTO_INCREMENT=449 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `is_read`, `sender_id`, `created_by`, `created_at`, `related_table`, `related_id`) VALUES
(1, 1, 'Welcome to Loan Management System', 'Thank you for registering with Loan Management System.', 'system', 1, NULL, NULL, '2025-11-29 10:10:21', NULL, NULL),
(2, 1, 'New Customer Added', 'A new customer \'Muwanji Ronald Bawande\' has been added to the system. Customer ID: #2', 'system', 1, NULL, NULL, '2025-11-30 14:28:36', NULL, NULL),
(3, 2, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 1, NULL, NULL, '2025-11-30 14:28:36', NULL, NULL),
(4, 2, 'Loan Approved', 'Your loan application #1 has been approved.', 'system', 1, NULL, NULL, '2025-11-30 14:29:14', NULL, NULL),
(5, 2, 'Loan Disbursed', 'Your loan #1 has been disbursed and is now active. Amount: UGX 200,000', 'system', 1, NULL, NULL, '2025-11-30 14:29:23', NULL, NULL),
(7, 1, 'New Officer Registration', 'A new officer registration (Muwanji) requires approval. View in Admin -> Officers.', 'system', 1, 3, 3, '2025-11-30 15:40:57', NULL, NULL),
(15, 1, 'greetings', 'Hello', 'loan', 1, 1, 1, '2025-11-30 18:00:57', NULL, NULL),
(16, 2, 'greetings', 'Hello', 'loan', 1, 1, 1, '2025-11-30 18:00:57', NULL, NULL),
(18, 1, 'Reply to: greetings', 'Reply from Muwanji:\n\nyes sir', 'system', 1, 3, 3, '2025-11-30 18:02:30', NULL, NULL),
(22, 1, 'New Customer Added', 'A new customer \'Marion\' has been added to the system. Customer ID: #3', 'system', 1, NULL, NULL, '2025-12-01 14:51:30', NULL, NULL),
(23, 4, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2025-12-01 14:51:30', NULL, NULL),
(24, 4, 'Loan Approved', 'Your loan application #5 has been approved.', 'system', 0, NULL, NULL, '2025-12-01 14:52:42', NULL, NULL),
(25, 2, 'Loan Approved', 'Your loan application #2 has been approved.', 'system', 1, NULL, NULL, '2025-12-01 14:52:57', NULL, NULL),
(26, 4, 'Loan Disbursed', 'Your loan #5 has been disbursed and is now active. Amount: UGX 200,000', 'system', 0, NULL, NULL, '2025-12-01 14:54:21', NULL, NULL),
(27, 2, 'Loan Rejected', 'Your loan application #6 has been rejected. Reason: Not approved', 'system', 1, NULL, NULL, '2025-12-01 15:06:35', NULL, NULL),
(28, 1, 'New Customer Added', 'A new customer \'Marion\' has been added to the system. Customer ID: #4', 'system', 1, NULL, NULL, '2025-12-02 06:56:10', NULL, NULL),
(29, 4, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2025-12-02 06:56:10', NULL, NULL),
(30, 1, 'New Customer Added', 'A new customer \'Mahad\' has been added to the system. Customer ID: #5', 'system', 1, NULL, NULL, '2025-12-02 07:28:34', NULL, NULL),
(31, 1, 'New Loan Application Pending Approval', 'Officer Muwanji has added a new customer \'Mahad\' with a pending loan application of UGX 200,000. Please review and approve.', 'system', 1, 3, 3, '2025-12-02 07:28:34', NULL, NULL),
(32, 5, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2025-12-02 07:28:34', NULL, NULL),
(33, 5, 'Loan Approved', 'Your loan application #8 has been approved.', 'system', 0, NULL, NULL, '2025-12-02 08:12:18', NULL, NULL),
(34, 5, 'Loan Disbursed', 'Your loan #8 has been disbursed and is now active. Amount: UGX 200,000', 'system', 0, NULL, NULL, '2025-12-02 08:12:22', NULL, NULL),
(35, 4, 'Loan Approved', 'Your loan application #7 has been approved.', 'system', 0, NULL, NULL, '2025-12-02 08:12:25', NULL, NULL),
(36, 4, 'Loan Disbursed', 'Your loan #7 has been disbursed and is now active. Amount: UGX 200,000', 'system', 0, NULL, NULL, '2025-12-02 08:12:29', NULL, NULL),
(37, 1, 'New Payment Recorded', 'Payment of UGX 200,000 received from customer \'Mahad\' for Loan ID: #8', 'system', 1, NULL, NULL, '2025-12-02 08:14:24', NULL, NULL),
(38, 1, 'New Payment Recorded', 'Payment of UGX 10,000 received from customer \'Marion\' for Loan ID: #7', 'system', 1, NULL, NULL, '2025-12-02 12:39:47', NULL, NULL),
(39, 1, 'New Payment Recorded', 'Payment of UGX 10,000 received from customer \'Marion\' for Loan ID: #7', 'system', 1, NULL, NULL, '2025-12-02 12:52:19', NULL, NULL),
(40, 1, 'Form Fee Collected', 'Form fee of UGX 10,000 collected for Loan #7.', 'system', 1, NULL, NULL, '2025-12-02 14:02:00', NULL, NULL),
(41, 1, 'New Customer Added', 'A new customer \'Aunt Aisha\' has been added to the system. Customer ID: #6', 'system', 1, NULL, NULL, '2025-12-02 14:06:29', NULL, NULL),
(42, 6, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 1, NULL, NULL, '2025-12-02 14:06:29', NULL, NULL),
(43, 6, 'Loan Approved', 'Your loan application #9 has been approved.', 'system', 1, NULL, NULL, '2025-12-02 14:06:41', NULL, NULL),
(44, 6, 'Form Fee Due', 'A form processing fee of UGX 10,000 is required for your approved loan #9. Please pay this fee to complete the process.', 'system', 1, NULL, NULL, '2025-12-02 14:06:41', NULL, NULL),
(45, 6, 'Loan Disbursed', 'Your loan #9 has been disbursed and is now active. Amount: UGX 200,000', 'system', 1, NULL, NULL, '2025-12-02 14:14:07', NULL, NULL),
(46, 1, 'Form Fee Collected', 'Form fee of UGX 10,000 collected for Loan #9.', 'system', 1, NULL, NULL, '2025-12-02 14:19:20', NULL, NULL),
(48, 1, 'New Payment Recorded', 'Payment of UGX 150,000 received from customer \'Boogere\' for Loan ID: #9', 'system', 1, NULL, NULL, '2025-12-03 06:47:31', NULL, NULL),
(49, 1, 'New Customer Added', 'A new customer \'Aunt Aisha\' has been added to the system. Customer ID: #7', 'system', 1, NULL, NULL, '2025-12-03 06:54:52', NULL, NULL),
(50, 7, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2025-12-03 06:54:52', NULL, NULL),
(51, 7, 'Loan Approved', 'Your loan application #10 has been approved.', 'system', 0, NULL, NULL, '2025-12-03 06:55:25', NULL, NULL),
(52, 7, 'Form Fee Due', 'A form processing fee of UGX 20,000 is required for your approved loan #10. Please pay this fee to complete the process.', 'system', 0, NULL, NULL, '2025-12-03 06:55:25', NULL, NULL),
(53, 7, 'Loan Disbursed', 'Your loan #10 has been disbursed and is now active. Amount: UGX 700,000', 'system', 0, NULL, NULL, '2025-12-03 06:56:14', NULL, NULL),
(54, 1, 'Form Fee Collected', 'Form fee of UGX 20,000 collected for Loan #10.', 'system', 1, NULL, NULL, '2025-12-03 06:56:33', NULL, NULL),
(55, 1, 'Website Contact: Infomation', 'Name: Kabuuka J White\nEmail: ronaldscofild@gmail.com\nPhone: 0780247121\n\nMessage:\nI want to know more about this', '', 1, NULL, NULL, '2025-12-05 09:39:59', NULL, NULL),
(57, 1, 'Website Contact: Greetings', 'Name: Musiige Alfred\nEmail: alfred@gmail.com\nPhone: 0764779478\n\nMessage:\nHello', '', 1, NULL, NULL, '2025-12-08 06:41:53', NULL, NULL),
(58, 3, 'Account Approved', 'Hello Muwanji Ronald, your officer account has been approved by admin. hello again', 'system', 1, NULL, NULL, '2025-12-08 06:47:42', NULL, NULL),
(59, 3, 'reminder', 'call', 'reminder', 1, 1, 1, '2025-12-08 06:48:59', NULL, NULL),
(60, 1, 'Reply to: reminder', 'Reply from Muwanji Ronald:\n\nwat', 'system', 1, 3, 3, '2025-12-08 06:49:25', NULL, NULL),
(61, 1, 'Website Contact: Inquiry', 'Name: Lubega Ronald\nEmail: lubega@gmail.com\nPhone: 0764779423\n\nMessage:\nI need more info on this', '', 1, NULL, NULL, '2025-12-08 07:24:27', NULL, NULL),
(62, 1, 'New Payment Recorded', 'Payment of UGX 50,000 received from customer \'Boogere\' for Loan ID: #9', 'system', 1, NULL, NULL, '2025-12-08 07:30:37', NULL, NULL),
(63, 8, 'Welcome to Loan Management System', 'Thank you for registering with Loan Management System.', 'system', 1, NULL, NULL, '2025-12-08 07:47:12', NULL, NULL),
(64, 1, 'New Officer Registration', 'A new officer registration (Kitatta Emmanuel) requires approval. View in Admin -> Officers.', 'system', 1, 8, 8, '2025-12-08 07:47:13', NULL, NULL),
(65, 8, 'Account Approved', 'Hello Kitatta Emmanuel, your officer account has been approved by admin. Welcome Kitatta', 'system', 1, NULL, NULL, '2025-12-08 07:48:21', NULL, NULL),
(66, 1, 'New Customer Added', 'A new customer \'Nakalembe Martha Linda\' has been added to the system. Customer ID: #8', 'system', 1, NULL, NULL, '2025-12-08 08:52:31', NULL, NULL),
(67, 9, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2025-12-08 08:52:31', NULL, NULL),
(68, 9, 'Loan Approved', 'Your loan application #11 has been approved.', 'system', 0, NULL, NULL, '2025-12-08 08:52:49', NULL, NULL),
(69, 9, 'Form Fee Due', 'A form processing fee of UGX 10,000 is required for your approved loan #11. Please pay this fee to complete the process.', 'system', 0, NULL, NULL, '2025-12-08 08:52:49', NULL, NULL),
(70, 9, 'Loan Disbursed', 'Your loan #11 has been disbursed and is now active. Amount: UGX 1,500', 'system', 0, NULL, NULL, '2025-12-08 08:52:52', NULL, NULL),
(71, 1, 'Form Fee Collected', 'Form fee of UGX 10,000 collected for Loan #11.', 'system', 1, NULL, NULL, '2025-12-08 08:53:06', NULL, NULL),
(72, 1, 'New Payment Recorded', 'Payment of UGX 2,550 received from customer \'Martha Martha\' for Loan ID: #11', 'system', 1, NULL, NULL, '2025-12-08 08:53:59', NULL, NULL),
(73, 1, 'New Customer Added', 'A new customer \'kintu Alex\' has been added to the system. Customer ID: #9', 'system', 1, NULL, NULL, '2025-12-08 09:44:24', NULL, NULL),
(74, 10, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2025-12-08 09:44:24', NULL, NULL),
(75, 10, 'Loan Approved', 'Your loan application #12 has been approved.', 'system', 0, NULL, NULL, '2025-12-08 09:45:04', NULL, NULL),
(76, 10, 'Form Fee Due', 'A form processing fee of UGX 10,000 is required for your approved loan #12. Please pay this fee to complete the process.', 'system', 0, NULL, NULL, '2025-12-08 09:45:04', NULL, NULL),
(77, 10, 'Loan Disbursed', 'Your loan #12 has been disbursed and is now active. Amount: UGX 250,000', 'system', 0, NULL, NULL, '2025-12-08 09:45:10', NULL, NULL),
(78, 1, 'New Customer Added', 'A new customer \'Nakimbugwe Josephine\' has been added to the system. Customer ID: #10', 'system', 1, NULL, NULL, '2025-12-08 09:48:17', NULL, NULL),
(79, 11, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2025-12-08 09:48:17', NULL, NULL),
(80, 11, 'Loan Rejected', 'Your loan application #13 has been rejected. Reason: Not approved', 'system', 0, NULL, NULL, '2025-12-08 09:48:37', NULL, NULL),
(82, 12, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2025-12-08 09:52:46', NULL, NULL),
(87, 8, 'Account Approved', 'Hello Kitatta Emmanuel, your officer account has been approved by admin. ', 'system', 1, NULL, NULL, '2025-12-12 09:09:49', NULL, NULL),
(90, 12, 'Loan Rejected', 'Your loan application #14 has been rejected. Reason: Not approved', 'system', 0, NULL, NULL, '2025-12-15 08:18:00', NULL, NULL),
(92, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 21:42:58', NULL, NULL),
(93, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 21:42:58', NULL, NULL),
(94, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 21:42:58', NULL, NULL),
(96, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 21:44:40', NULL, NULL),
(97, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 21:44:40', NULL, NULL),
(98, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 21:44:40', NULL, NULL),
(99, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 21:44:40', NULL, NULL),
(100, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 21:52:08', NULL, NULL),
(101, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 21:52:08', NULL, NULL),
(102, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 21:52:08', NULL, NULL),
(103, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 21:52:08', NULL, NULL),
(105, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 22:05:26', NULL, NULL),
(106, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 22:05:26', NULL, NULL),
(107, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 22:05:26', NULL, NULL),
(111, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 22:12:36', NULL, NULL),
(112, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 22:17:33', NULL, NULL),
(114, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-17 22:17:33', NULL, NULL),
(128, 1, 'New Loan Application Pending Approval', 'Officer Muwanji Ronald has created a new loan application #15 for customer \'Sebbi Salama\' with amount UGX 100,000. Please review and approve.', 'system', 1, 3, 3, '2025-12-18 06:39:59', NULL, NULL),
(133, 12, 'Loan Approved', 'Your loan application #15 has been approved.', 'system', 0, NULL, NULL, '2025-12-18 06:40:47', NULL, NULL),
(134, 12, 'Form Fee Due', 'A form processing fee of UGX 10,000 is required for your approved loan #15. Please pay this fee to complete the process.', 'system', 0, NULL, NULL, '2025-12-18 06:40:47', NULL, NULL),
(135, 12, 'Loan Disbursed', 'Your loan #15 has been disbursed and is now active. Amount: UGX 100,000', 'system', 0, NULL, NULL, '2025-12-18 06:40:52', NULL, NULL),
(136, 1, 'Form Fee Collected', 'Form fee of UGX 10,000 collected for Loan #15.', 'system', 1, NULL, NULL, '2025-12-18 06:41:31', NULL, NULL),
(145, 3, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-18 06:53:55', NULL, NULL),
(146, 8, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-18 06:53:55', NULL, NULL),
(147, 1, 'New Loan Application Pending Approval', 'Officer Muwanji Ronald has created a new loan application #16 for customer \'Sebbi Salama\' with amount UGX 1,200,000. Please review and approve.', 'system', 1, 3, 3, '2025-12-18 20:33:52', NULL, NULL),
(148, 12, 'Loan Approved', 'Your loan application #16 has been approved.', 'system', 0, NULL, NULL, '2025-12-18 20:34:37', NULL, NULL),
(149, 12, 'Form Fee Due', 'A form processing fee of UGX 20,000 is required for your approved loan #16. Please pay this fee to complete the process.', 'system', 0, NULL, NULL, '2025-12-18 20:34:37', NULL, NULL),
(150, 12, 'Loan Disbursed', 'Your loan #16 has been disbursed and is now active. Amount: UGX 1,200,000', 'system', 0, NULL, NULL, '2025-12-18 20:34:44', NULL, NULL),
(152, 1, 'New Payment Recorded', 'Payment of UGX 1,440,000 received from customer \'Sebbi Salama\' for Loan ID: #16', 'system', 1, NULL, NULL, '2025-12-18 20:45:09', NULL, NULL),
(153, 1, 'New Payment Recorded', 'Payment of UGX 20,000 received from customer \'Marion\' for Loan ID: #7', 'system', 1, NULL, NULL, '2025-12-18 20:50:56', NULL, NULL),
(154, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-18 22:19:38', NULL, NULL),
(155, 3, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-19 18:39:22', NULL, NULL),
(156, 8, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-19 18:39:22', NULL, NULL),
(157, 1, 'Form Fee Collected', 'Form fee of UGX 10,000 collected for Loan #12.', 'system', 1, NULL, NULL, '2025-12-19 19:36:51', NULL, NULL),
(158, 8, 'Account Approved', 'Hello Kitatta Emmie, your officer account has been approved by admin. ', 'system', 1, NULL, NULL, '2025-12-19 19:42:11', NULL, NULL),
(159, 1, 'Website Contact: Infomation', 'Name: Kabuuka J White\nEmail: ronaldscofild@gmail.com\nPhone: 0780247121\n\nMessage:\nyooo', '', 1, NULL, NULL, '2025-12-19 21:22:13', NULL, NULL),
(160, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-19 22:27:21', NULL, NULL),
(161, 1, 'New Payment Recorded', 'Payment of UGX 120,000 received from customer \'Sebbi Salama\' for Loan ID: #15', 'system', 1, NULL, NULL, '2025-12-20 08:35:26', NULL, NULL),
(162, 1, 'New Payment Recorded', 'Payment of UGX 5,000 received from customer \'Morris\' for Loan ID: #9', 'system', 1, NULL, NULL, '2025-12-20 12:02:02', NULL, NULL),
(164, 1, 'New Customer Added', 'A new customer \'Muwanji Ronald Bawande\' has been added to the system. Customer ID: #12', 'system', 1, NULL, NULL, '2025-12-20 12:40:26', NULL, NULL),
(165, 1, 'New Loan Application Pending Approval', 'Officer Muwanji Ronald has added a new customer \'Muwanji Ronald Bawande\' with a pending loan application of UGX 1,000,000. Please review and approve.', 'system', 1, 3, 3, '2025-12-20 12:40:26', NULL, NULL),
(166, 13, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2025-12-20 12:40:26', NULL, NULL),
(167, 1, 'New Customer Added', 'A new customer \'Mulindwa Joseph\' has been added to the system. Customer ID: #13', 'system', 1, NULL, NULL, '2025-12-20 13:16:47', NULL, NULL),
(168, 1, 'New Loan Application Pending Approval', 'Officer Muwanji Ronald has added a new customer \'Mulindwa Joseph\' with a pending loan application of UGX 1,000,000. Please review and approve.', 'system', 1, 3, 3, '2025-12-20 13:16:47', NULL, NULL),
(169, 14, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2025-12-20 13:16:47', NULL, NULL),
(170, 1, 'Website Contact: Inquiry', 'Name: Musoke Wyclif\nEmail: wyclif@gmail.com\nPhone: 0780247678\n\nMessage:\nerty', '', 1, NULL, NULL, '2025-12-21 12:29:41', NULL, NULL),
(171, 3, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-21 12:29:49', NULL, NULL),
(172, 8, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-21 12:29:49', NULL, NULL),
(173, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2025-12-21 12:29:49', NULL, NULL),
(174, 1, 'New Payment Recorded', 'Payment of UGX 10,000 received from customer \'Morris\' for Loan ID: #9', 'system', 1, NULL, NULL, '2025-12-21 12:33:24', NULL, NULL),
(175, 3, 'Due Loans', 'Call Morris', 'reminder', 1, 1, 1, '2025-12-21 12:44:06', NULL, NULL),
(176, 1, 'New Payment Recorded', 'Payment of UGX 20,000 received from customer \'kintu Alex\' for Loan ID: #12', 'system', 1, NULL, NULL, '2025-12-21 12:44:58', NULL, NULL),
(177, 3, 'Account Approved', 'Hello Muwanji Ronald, your officer account has been approved by admin. ', 'system', 1, NULL, NULL, '2025-12-21 12:51:29', NULL, NULL),
(178, 3, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-02 12:46:07', NULL, NULL),
(179, 8, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-02 12:46:07', NULL, NULL),
(180, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-02 12:46:07', NULL, NULL),
(181, 1, 'New Payment Recorded', 'Payment of UGX 55,000 received from customer \'kintu Alexis\' for Loan ID: #12', 'system', 1, NULL, NULL, '2026-01-02 13:01:05', NULL, NULL),
(182, 3, 'Account Approved', 'Hello Muwanji Ronald, your officer account has been approved by admin. Forgiven', 'system', 1, NULL, NULL, '2026-01-02 13:02:42', NULL, NULL),
(183, 1, 'New Payment Recorded', 'Payment of UGX 250,000 received from customer \'Mulindwa Josep\' for Loan ID: #18', 'system', 1, NULL, NULL, '2026-01-02 13:03:37', NULL, NULL),
(185, 3, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-03 14:59:17', NULL, NULL),
(186, 8, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-03 14:59:17', NULL, NULL),
(188, 8, 'Account Approved', 'Hello Kitatta Emma, your officer account has been approved by admin. ', 'system', 1, NULL, NULL, '2026-01-03 15:04:53', NULL, NULL),
(189, 3, 'Account Approved', 'Hello Muwanji Ronald, your officer account has been approved by admin. ', 'system', 1, NULL, NULL, '2026-01-03 15:08:26', NULL, NULL),
(192, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-04 09:09:09', NULL, NULL),
(193, 1, 'New Customer Added', 'A new customer \'Musoke\' has been added to the system. Customer ID: #14', 'system', 1, NULL, NULL, '2026-01-04 12:55:06', NULL, NULL),
(194, 1, 'New Loan Application Pending Approval', 'Officer Muwanji Ronald has added a new customer \'Musoke\' with a pending loan application of UGX 1,000,000. Please review and approve.', 'system', 1, 3, 3, '2026-01-04 12:55:06', NULL, NULL),
(195, 15, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2026-01-04 12:55:06', NULL, NULL),
(196, 1, 'Form Fee Collected', 'Form fee of UGX 20,000 collected for Loan #20.', 'system', 1, NULL, NULL, '2026-01-04 13:04:05', NULL, NULL),
(197, 1, 'Form Fee Collected', 'Form fee of UGX 10,000 collected for Loan #21.', 'system', 1, NULL, NULL, '2026-01-04 13:05:59', NULL, NULL),
(198, 1, 'New Payment Recorded', 'Payment of UGX 110,000 received from customer \'Musoke\' for Loan ID: #21', 'system', 1, NULL, NULL, '2026-01-04 13:06:58', NULL, NULL),
(199, 16, 'Welcome to Loan Management System', 'Thank you for registering with Loan Management System.', 'system', 1, NULL, NULL, '2026-01-07 13:39:45', NULL, NULL),
(200, 1, 'New Officer Registration', 'A new officer registration (Joep) requires approval. View in Admin -> Officers.', 'system', 1, 16, 16, '2026-01-07 13:39:45', NULL, NULL),
(201, 16, 'Account Approved', 'Hello Joep, your officer account has been approved by admin. ', 'system', 1, NULL, NULL, '2026-01-07 13:40:33', NULL, NULL),
(202, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(203, 2, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(204, 3, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(205, 4, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(206, 5, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(207, 6, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(208, 7, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(209, 8, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(210, 9, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(211, 10, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(212, 11, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(213, 12, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(214, 13, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(215, 14, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(216, 15, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(217, 16, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-09 12:56:07', NULL, NULL),
(218, 17, 'Welcome to Loan Management System', 'Thank you for registering with Loan Management System.', 'system', 1, NULL, NULL, '2026-01-10 10:55:25', NULL, NULL),
(219, 1, 'New Officer Registration', 'A new officer registration (Cathy) requires approval. View in Admin -> Officers.', 'system', 1, 17, 17, '2026-01-10 10:55:25', NULL, NULL),
(220, 17, 'Account Approved', 'Hello Cathy, your officer account has been approved by admin. ', 'system', 1, NULL, NULL, '2026-01-10 10:56:21', NULL, NULL),
(221, 17, 'Account Approved', 'Hello Cathy, your officer account has been approved by admin. ', 'system', 1, NULL, NULL, '2026-01-10 10:56:26', NULL, NULL),
(222, 17, 'Account Approved', 'Hello Cathy, your officer account has been approved by admin. ', 'system', 1, NULL, NULL, '2026-01-10 10:56:28', NULL, NULL),
(223, 17, 'Account Approved', 'Hello Cathy, your officer account has been approved by admin. ', 'system', 1, NULL, NULL, '2026-01-10 10:56:32', NULL, NULL),
(224, 17, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-10 10:56:55', NULL, NULL),
(225, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(226, 2, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(227, 3, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(228, 4, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(229, 5, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(230, 6, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(231, 7, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(232, 8, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(233, 9, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(234, 10, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(235, 11, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(236, 12, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(237, 13, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(238, 14, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(239, 15, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(240, 16, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-10 15:11:05', NULL, NULL),
(241, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(242, 2, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(243, 3, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(244, 4, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(245, 5, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(246, 6, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(247, 7, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(248, 8, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(249, 9, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(250, 10, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(251, 11, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(252, 12, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(253, 13, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(254, 14, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(255, 15, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(256, 16, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(257, 17, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-12 09:10:14', NULL, NULL),
(258, 1, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(259, 2, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(260, 3, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(261, 4, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(262, 5, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(263, 6, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(264, 7, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(265, 8, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(266, 9, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(267, 10, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(268, 11, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(269, 12, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(270, 13, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(271, 14, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(272, 15, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(273, 16, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(274, 17, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-12 09:10:15', NULL, NULL),
(275, 1, 'Loan Past Due: #13', 'Loan #13 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-12 10:12:54', NULL, NULL),
(276, 1, 'Loan Past Due: #14', 'Loan #14 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-12 10:12:54', NULL, NULL),
(277, 1, 'New Customer Added', 'A new customer \'Mash\' has been added to the system. Customer ID: #15', 'system', 1, NULL, NULL, '2026-01-12 13:50:23', NULL, NULL),
(278, 1, 'New Loan Application Pending Approval', 'Officer Cathy has added a new customer \'Mash\' with a pending loan application of UGX 1,000,000. Please review and approve.', 'system', 1, 17, 17, '2026-01-12 13:50:23', NULL, NULL),
(279, 18, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2026-01-12 13:50:23', NULL, NULL),
(280, 1, 'Form Fee Collected', 'Form fee of UGX 20,000 collected for Loan #22.', 'system', 1, NULL, NULL, '2026-01-12 14:04:47', NULL, NULL),
(281, 1, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-13 12:33:11', NULL, NULL),
(282, 1, 'Loan Past Due: #13', 'Loan #13 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-13 12:33:11', NULL, NULL),
(283, 1, 'Loan Past Due: #14', 'Loan #14 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-13 12:33:11', NULL, NULL),
(284, 1, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-13 12:33:11', NULL, NULL),
(285, 1, 'New Customer Added', 'A new customer \'Mash\' has been added to the system. Customer ID: #16', 'system', 1, NULL, NULL, '2026-01-13 12:38:50', NULL, NULL),
(286, 1, 'New Loan Application Pending Approval', 'Officer Cathy has added a new customer \'Mash\' with a pending loan application of UGX 1,000,000. Please review and approve.', 'system', 1, 17, 17, '2026-01-13 12:38:50', NULL, NULL),
(287, 19, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2026-01-13 12:38:50', NULL, NULL),
(288, 1, 'Form Fee Collected', 'Form fee of UGX 20,000 collected for Loan #23.', 'system', 1, NULL, NULL, '2026-01-13 12:40:53', NULL, NULL),
(289, 1, 'New Customer Added', 'A new customer \'Shaban\' has been added to the system. Customer ID: #17', 'system', 1, NULL, NULL, '2026-01-13 13:35:29', NULL, NULL),
(290, 1, 'New Loan Application Pending Approval', 'Officer Cathy has added a new customer \'Shaban\' with a pending loan application of UGX 1,000,000. Please review and approve.', 'system', 1, 17, 17, '2026-01-13 13:35:29', NULL, NULL),
(291, 20, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2026-01-13 13:35:29', NULL, NULL),
(292, 5, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-13 13:36:21', NULL, NULL),
(293, 5, 'Loan Past Due: #13', 'Loan #13 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-13 13:36:21', NULL, NULL),
(294, 5, 'Loan Past Due: #14', 'Loan #14 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-13 13:36:21', NULL, NULL),
(295, 5, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-13 13:36:21', NULL, NULL),
(296, 1, 'New Payment Recorded', 'Payment of UGX 500,000 received from customer \'Mash\' for Loan ID: #23', 'system', 1, NULL, NULL, '2026-01-13 13:41:23', NULL, NULL),
(297, 5, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-18 11:50:18', NULL, NULL),
(298, 5, 'Loan Past Due: #13', 'Loan #13 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-18 11:50:18', NULL, NULL),
(299, 5, 'Loan Past Due: #14', 'Loan #14 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-18 11:50:18', NULL, NULL),
(300, 5, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-18 11:50:18', NULL, NULL),
(301, 3, 'test', 'here we are', 'loan', 1, 1, 1, '2026-01-18 14:49:31', NULL, NULL),
(302, 8, 'test', 'here we are', 'loan', 1, 1, 1, '2026-01-18 14:49:31', NULL, NULL),
(303, 16, 'test', 'here we are', 'loan', 0, 1, 1, '2026-01-18 14:49:31', NULL, NULL),
(304, 17, 'test', 'here we are', 'loan', 1, 1, 1, '2026-01-18 14:49:31', NULL, NULL),
(305, 2, 'test', 'sdfghjk', 'reminder', 1, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(306, 3, 'test', 'sdfghjk', 'reminder', 1, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(307, 4, 'test', 'sdfghjk', 'reminder', 0, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(308, 5, 'test', 'sdfghjk', 'reminder', 0, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(309, 6, 'test', 'sdfghjk', 'reminder', 1, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(310, 7, 'test', 'sdfghjk', 'reminder', 0, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(311, 8, 'test', 'sdfghjk', 'reminder', 1, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(312, 9, 'test', 'sdfghjk', 'reminder', 0, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(313, 10, 'test', 'sdfghjk', 'reminder', 0, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(314, 11, 'test', 'sdfghjk', 'reminder', 0, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(315, 12, 'test', 'sdfghjk', 'reminder', 0, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(316, 13, 'test', 'sdfghjk', 'reminder', 0, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(317, 14, 'test', 'sdfghjk', 'reminder', 0, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(318, 15, 'test', 'sdfghjk', 'reminder', 0, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(319, 16, 'test', 'sdfghjk', 'reminder', 0, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(321, 18, 'test', 'sdfghjk', 'reminder', 0, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(322, 19, 'test', 'sdfghjk', 'reminder', 0, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(323, 20, 'test', 'sdfghjk', 'reminder', 0, 1, 1, '2026-01-18 14:50:44', NULL, NULL),
(324, 1, 'Reply to: test', 'Reply from Cathy:\n\nthere we go', 'system', 1, 17, 17, '2026-01-18 14:51:23', NULL, NULL),
(325, 5, 'Loan Past Due: #9', 'Loan #9 has past-due installments (next overdue date: 2025-12-09). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-19 15:20:45', NULL, NULL),
(326, 5, 'Loan Past Due: #13', 'Loan #13 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-19 15:20:45', NULL, NULL),
(327, 5, 'Loan Past Due: #14', 'Loan #14 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-19 15:20:45', NULL, NULL),
(328, 5, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-19 15:20:45', NULL, NULL),
(329, 4, 'Loan Past Due: #22', 'Loan #22 has past-due installments (next overdue date: 2026-01-19). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-20 09:19:54', NULL, NULL),
(330, 1, 'New Payment Recorded', 'Payment of UGX 5,000 received from customer \'Morris\' for Loan ID: #9', 'system', 1, NULL, NULL, '2026-01-20 10:45:26', NULL, NULL),
(331, 1, 'New Payment Recorded', 'Payment of UGX 400,000 received from customer \'Mash Little\' for Loan ID: #23', 'system', 1, NULL, NULL, '2026-01-20 12:04:35', NULL, NULL),
(332, 3, 'Loan Access Granted', 'You have been granted access to Loan #23.', 'system', 1, 1, 1, '2026-01-20 12:20:23', NULL, NULL),
(333, 1, 'Loan Access Granted', 'Access to Loan #23 has been granted to Officer #3.', 'system', 1, 1, 1, '2026-01-20 12:20:23', NULL, NULL),
(334, 21, 'Welcome to Loan Management System', 'Thank you for registering with Loan Management System.', 'system', 1, NULL, NULL, '2026-01-21 17:30:27', NULL, NULL),
(335, 5, 'Loan Past Due: #13', 'Loan #13 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-21 17:30:33', NULL, NULL),
(336, 5, 'Loan Past Due: #14', 'Loan #14 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-21 17:30:33', NULL, NULL),
(337, 5, 'Loan Past Due: #17', 'Loan #17 has past-due installments (next overdue date: 2026-01-20). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-21 17:30:33', NULL, NULL),
(338, 5, 'Loan Past Due: #18', 'Loan #18 has past-due installments (next overdue date: 2026-01-20). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-21 17:30:33', NULL, NULL),
(339, 5, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-21 17:30:33', NULL, NULL),
(340, 4, 'Loan Past Due: #22', 'Loan #22 has past-due installments (next overdue date: 2026-01-19). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-21 17:30:33', NULL, NULL),
(341, 22, 'Welcome to Loan Management System', 'Thank you for registering with Loan Management System.', 'system', 1, NULL, NULL, '2026-01-21 17:36:13', NULL, NULL),
(342, 1, 'New Officer Registration', 'A new officer registration (Mugerwa) requires approval. View in Admin -> Officers.', 'system', 1, 22, 22, '2026-01-21 17:36:13', NULL, NULL),
(343, 21, 'New Officer Registration', 'A new officer registration (Mugerwa) requires approval. View in Admin -> Officers.', 'system', 1, 22, 22, '2026-01-21 17:36:13', NULL, NULL),
(344, 22, 'Account Approved', 'Hello Mugerwa, your officer account has been approved by admin. ', 'system', 1, NULL, NULL, '2026-01-21 17:36:53', NULL, NULL),
(345, 1, 'New Payment Recorded', 'Payment of UGX 10,000 received from customer \'Mash Little\' for Loan ID: #23', 'system', 1, NULL, NULL, '2026-01-22 09:56:23', NULL, NULL),
(346, 21, 'New Payment Recorded', 'Payment of UGX 10,000 received from customer \'Mash Little\' for Loan ID: #23', 'system', 0, NULL, NULL, '2026-01-22 09:56:23', NULL, NULL),
(347, 3, 'Loan Access Granted', 'You have been granted access to Loan #23.', 'system', 1, 1, 1, '2026-01-22 10:04:23', NULL, NULL),
(348, 1, 'Loan Access Granted', 'Access to Loan #23 has been granted to Officer #3.', 'system', 1, 1, 1, '2026-01-22 10:04:23', NULL, NULL),
(349, 3, 'Loan Access Granted', 'You have been granted access to Loan #25.', 'system', 1, 1, 1, '2026-01-22 10:06:32', NULL, NULL),
(350, 1, 'Loan Access Granted', 'Access to Loan #25 has been granted to Officer #3.', 'system', 1, 1, 1, '2026-01-22 10:06:32', NULL, NULL),
(351, 1, 'New Payment Recorded', 'Payment of UGX 200,000 received from customer \'Muwanji Ronald Bawande\' for Loan ID: #17', 'system', 1, NULL, NULL, '2026-01-22 10:46:58', NULL, NULL),
(352, 21, 'New Payment Recorded', 'Payment of UGX 200,000 received from customer \'Muwanji Ronald Bawande\' for Loan ID: #17', 'system', 0, NULL, NULL, '2026-01-22 10:46:58', NULL, NULL),
(353, 23, 'Welcome to Loan Management System', 'Thank you for registering with Loan Management System.', 'system', 1, NULL, NULL, '2026-01-22 19:03:06', NULL, NULL),
(354, 1, 'New Officer Registration', 'A new officer registration (Sekajja Emmanuel) requires approval. View in Admin -> Officers.', 'system', 1, 23, 23, '2026-01-22 19:03:06', NULL, NULL),
(355, 21, 'New Officer Registration', 'A new officer registration (Sekajja Emmanuel) requires approval. View in Admin -> Officers.', 'system', 0, 23, 23, '2026-01-22 19:03:06', NULL, NULL),
(356, 5, 'Loan Past Due: #13', 'Loan #13 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-22 19:03:27', NULL, NULL);
INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `notification_type`, `is_read`, `sender_id`, `created_by`, `created_at`, `related_table`, `related_id`) VALUES
(357, 5, 'Loan Past Due: #14', 'Loan #14 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-22 19:03:27', NULL, NULL),
(358, 5, 'Loan Past Due: #17', 'Loan #17 has past-due installments (next overdue date: 2026-01-20). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-22 19:03:27', NULL, NULL),
(359, 5, 'Loan Past Due: #18', 'Loan #18 has past-due installments (next overdue date: 2026-01-20). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-22 19:03:27', NULL, NULL),
(360, 5, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-22 19:03:27', NULL, NULL),
(361, 4, 'Loan Past Due: #22', 'Loan #22 has past-due installments (next overdue date: 2026-01-19). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-22 19:03:27', NULL, NULL),
(362, 23, 'Account Approved', 'Hello Sekajja Emmanuel, your officer account has been approved by admin. ', 'system', 1, NULL, NULL, '2026-01-22 19:03:52', NULL, NULL),
(363, 1, 'New Customer Added', 'A new customer \'Dwalo Bernard\' has been added to the system. Customer ID: #18', 'system', 1, NULL, NULL, '2026-01-22 19:14:58', NULL, NULL),
(364, 21, 'New Customer Added', 'A new customer \'Dwalo Bernard\' has been added to the system. Customer ID: #18', 'system', 0, NULL, NULL, '2026-01-22 19:14:58', NULL, NULL),
(365, 1, 'New Loan Application Pending Approval', 'Officer Sekajja Emmanuel has added a new customer \'Dwalo Bernard\' with a pending loan application of UGX 200,000. Please review and approve.', 'system', 1, 23, 23, '2026-01-22 19:14:58', NULL, NULL),
(366, 21, 'New Loan Application Pending Approval', 'Officer Sekajja Emmanuel has added a new customer \'Dwalo Bernard\' with a pending loan application of UGX 200,000. Please review and approve.', 'system', 0, 23, 23, '2026-01-22 19:14:58', NULL, NULL),
(367, 24, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2026-01-22 19:14:58', NULL, NULL),
(368, 1, 'New Customer Added', 'A new customer \'Namusisi Patience\' has been added to the system. Customer ID: #19', 'system', 1, NULL, NULL, '2026-01-22 20:03:12', NULL, NULL),
(369, 21, 'New Customer Added', 'A new customer \'Namusisi Patience\' has been added to the system. Customer ID: #19', 'system', 0, NULL, NULL, '2026-01-22 20:03:12', NULL, NULL),
(370, 1, 'New Loan Application Pending Approval', 'Officer Sekajja Emmanuel has added a new customer \'Namusisi Patience\' with a pending loan application of UGX 750,000. Please review and approve.', 'system', 1, 23, 23, '2026-01-22 20:03:12', NULL, NULL),
(371, 21, 'New Loan Application Pending Approval', 'Officer Sekajja Emmanuel has added a new customer \'Namusisi Patience\' with a pending loan application of UGX 750,000. Please review and approve.', 'system', 0, 23, 23, '2026-01-22 20:03:12', NULL, NULL),
(372, 1, 'Form Fee Collected', 'Form fee of UGX 20,000 collected for Loan #27.', 'system', 1, NULL, NULL, '2026-01-22 20:06:55', NULL, NULL),
(373, 21, 'Form Fee Collected', 'Form fee of UGX 20,000 collected for Loan #27.', 'system', 0, NULL, NULL, '2026-01-22 20:06:55', NULL, NULL),
(374, 1, 'Form Fee Collected', 'Form fee of UGX 10,000 collected for Loan #26.', 'system', 1, NULL, NULL, '2026-01-22 22:11:17', NULL, NULL),
(375, 21, 'Form Fee Collected', 'Form fee of UGX 10,000 collected for Loan #26.', 'system', 0, NULL, NULL, '2026-01-22 22:11:17', NULL, NULL),
(376, 23, 'Loan Access Granted', 'You have been granted access to Loan #23.', 'system', 1, 1, 1, '2026-01-22 22:48:32', NULL, NULL),
(377, 1, 'Loan Access Granted', 'Access to Loan #23 has been granted to Officer #23.', 'system', 1, 1, 1, '2026-01-22 22:48:32', NULL, NULL),
(378, 1, 'New Payment Recorded', 'Payment of UGX 200,000 received from customer \'Dwalo Bernard\' for Loan ID: #26', 'system', 1, NULL, NULL, '2026-01-22 23:35:02', NULL, NULL),
(379, 21, 'New Payment Recorded', 'Payment of UGX 200,000 received from customer \'Dwalo Bernard\' for Loan ID: #26', 'system', 0, NULL, NULL, '2026-01-22 23:35:02', NULL, NULL),
(380, 1, 'Loan Past Due: #13', 'Loan #13 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-23 09:04:24', NULL, NULL),
(381, 21, 'Loan Past Due: #13', 'Loan #13 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-23 09:04:24', NULL, NULL),
(382, 1, 'Loan Past Due: #14', 'Loan #14 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-23 09:04:24', NULL, NULL),
(383, 21, 'Loan Past Due: #14', 'Loan #14 has past-due installments (next overdue date: 2026-01-08). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-23 09:04:24', NULL, NULL),
(384, 1, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-23 09:04:24', NULL, NULL),
(385, 21, 'Loan Past Due: #20', 'Loan #20 has past-due installments (next overdue date: 2026-01-11). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-23 09:04:24', NULL, NULL),
(386, 1, 'Loan Past Due: #22', 'Loan #22 has past-due installments (next overdue date: 2026-01-19). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-23 09:04:24', NULL, NULL),
(387, 21, 'Loan Past Due: #22', 'Loan #22 has past-due installments (next overdue date: 2026-01-19). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-23 09:04:24', NULL, NULL),
(388, 1, 'Loan Past Due: #18', 'Loan #18 has past-due installments (next overdue date: 2026-01-20). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-23 09:04:24', NULL, NULL),
(389, 21, 'Loan Past Due: #18', 'Loan #18 has past-due installments (next overdue date: 2026-01-20). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-23 09:04:24', NULL, NULL),
(391, 21, 'Loan Past Due: #17', 'Loan #17 has past-due installments (next overdue date: 2026-01-20). Please review and follow up.', 'loan', 0, NULL, NULL, '2026-01-23 09:04:24', NULL, NULL),
(392, 17, 'Loan Past Due: #22', 'Loan #22 has past-due installments (next overdue date: 2026-01-19). Please review and follow up.', 'loan', 1, NULL, NULL, '2026-01-23 10:10:39', NULL, NULL),
(393, 1, 'Website Contact: Help', 'Name: Kwagala Emily\nEmail: emily@gmail.com\nPhone: 0720247121\n\nMessage:\nI need your services', '', 1, NULL, NULL, '2026-01-23 12:57:03', NULL, NULL),
(394, 21, 'Website Contact: Help', 'Name: Kwagala Emily\nEmail: emily@gmail.com\nPhone: 0720247121\n\nMessage:\nI need your services', '', 0, NULL, NULL, '2026-01-23 12:57:03', NULL, NULL),
(395, 16, 'Loan Access Granted', 'You have been granted access to Loan #27.', 'system', 0, 1, 1, '2026-01-23 16:59:32', NULL, NULL),
(396, 1, 'Loan Access Granted', 'Access to Loan #27 has been granted to Officer #16.', 'system', 1, 1, 1, '2026-01-23 16:59:32', NULL, NULL),
(397, 1, 'New Payment Recorded', 'Payment of UGX 90,000 received from customer \'Mash Little\' for Loan ID: #23', 'system', 1, NULL, NULL, '2026-01-24 10:32:07', NULL, NULL),
(398, 21, 'New Payment Recorded', 'Payment of UGX 90,000 received from customer \'Mash Little\' for Loan ID: #23', 'system', 0, NULL, NULL, '2026-01-24 10:32:07', NULL, NULL),
(399, 1, 'New Payment Recorded', 'Payment of UGX 100,000 received from customer \'Mash Little\' for Loan ID: #23', 'system', 1, NULL, NULL, '2026-01-24 12:44:02', NULL, NULL),
(400, 21, 'New Payment Recorded', 'Payment of UGX 100,000 received from customer \'Mash Little\' for Loan ID: #23', 'system', 0, NULL, NULL, '2026-01-24 12:44:02', NULL, NULL),
(401, 1, 'New Payment Recorded', 'Payment of UGX 100,000 received from customer \'Mash\' for Loan ID: #22', 'system', 1, NULL, NULL, '2026-01-24 12:45:17', NULL, NULL),
(402, 21, 'New Payment Recorded', 'Payment of UGX 100,000 received from customer \'Mash\' for Loan ID: #22', 'system', 0, NULL, NULL, '2026-01-24 12:45:17', NULL, NULL),
(403, 1, 'Form Fee Collected', 'Form fee of UGX 20,000 collected for Loan #14.', 'system', 1, NULL, NULL, '2026-01-24 13:44:55', NULL, NULL),
(404, 21, 'Form Fee Collected', 'Form fee of UGX 20,000 collected for Loan #14.', 'system', 0, NULL, NULL, '2026-01-24 13:44:55', NULL, NULL),
(406, 21, 'New Customer Added', 'A new customer \'Nagawa\' has been added to the system. Customer ID: #20', 'system', 0, NULL, NULL, '2026-01-24 19:11:04', NULL, NULL),
(407, 1, 'New Loan Application Pending Approval', 'Officer Sekajja Emmanuel has added a new customer \'Nagawa\' with a pending loan application of UGX 1,000,000. Please review and approve.', 'system', 1, 23, 23, '2026-01-24 19:11:04', NULL, NULL),
(408, 21, 'New Loan Application Pending Approval', 'Officer Sekajja Emmanuel has added a new customer \'Nagawa\' with a pending loan application of UGX 1,000,000. Please review and approve.', 'system', 0, 23, 23, '2026-01-24 19:11:04', NULL, NULL),
(409, 25, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2026-01-24 19:11:04', NULL, NULL),
(410, 1, 'Form Fee Collected', 'Form fee of UGX 20,000 collected for Loan #28.', 'system', 1, NULL, NULL, '2026-01-24 19:31:19', NULL, NULL),
(411, 21, 'Form Fee Collected', 'Form fee of UGX 20,000 collected for Loan #28.', 'system', 0, NULL, NULL, '2026-01-24 19:31:19', NULL, NULL),
(412, 1, 'Form Fee Collected', 'Form fee of UGX 20,000 collected for Loan #18.', 'system', 1, NULL, NULL, '2026-01-25 11:55:58', NULL, NULL),
(413, 21, 'Form Fee Collected', 'Form fee of UGX 20,000 collected for Loan #18.', 'system', 0, NULL, NULL, '2026-01-25 11:55:58', NULL, NULL),
(414, 17, 'Loan Access Granted', 'You have been granted access to Loan #28.', 'system', 1, 1, 1, '2026-01-25 12:46:23', NULL, NULL),
(415, 1, 'Loan Access Granted', 'Access to Loan #28 has been granted to Officer #17.', 'system', 1, 1, 1, '2026-01-25 12:46:23', NULL, NULL),
(416, 1, 'New Customer Added', 'A new customer \'Nakajja Molly\' has been added to the system. Customer ID: #21', 'system', 1, NULL, NULL, '2026-01-25 13:08:22', NULL, NULL),
(417, 21, 'New Customer Added', 'A new customer \'Nakajja Molly\' has been added to the system. Customer ID: #21', 'system', 0, NULL, NULL, '2026-01-25 13:08:22', NULL, NULL),
(418, 1, 'New Loan Application Pending Approval', 'Officer Catherine has added a new customer \'Nakajja Molly\' with a pending loan application of UGX 450,000. Please review and approve.', 'system', 1, 17, 17, '2026-01-25 13:08:22', NULL, NULL),
(419, 21, 'New Loan Application Pending Approval', 'Officer Catherine has added a new customer \'Nakajja Molly\' with a pending loan application of UGX 450,000. Please review and approve.', 'system', 0, 17, 17, '2026-01-25 13:08:22', NULL, NULL),
(420, 26, 'Account Created', 'Your customer account has been created. You can now apply for loans.', 'system', 0, NULL, NULL, '2026-01-25 13:08:23', NULL, NULL),
(421, 1, 'Form Fee Collected', 'Form fee of UGX 10,000 collected for Loan #29.', 'system', 1, NULL, NULL, '2026-01-25 13:10:45', NULL, NULL),
(422, 21, 'Form Fee Collected', 'Form fee of UGX 10,000 collected for Loan #29.', 'system', 0, NULL, NULL, '2026-01-25 13:10:45', NULL, NULL),
(423, 1, 'New Payment Recorded', 'Payment of UGX 1,150,000 received from customer \'Nagawa Teddi ole\' for Loan ID: #28', 'system', 1, NULL, NULL, '2026-01-25 13:14:14', NULL, NULL),
(424, 21, 'New Payment Recorded', 'Payment of UGX 1,150,000 received from customer \'Nagawa Teddi ole\' for Loan ID: #28', 'system', 0, NULL, NULL, '2026-01-25 13:14:14', NULL, NULL),
(425, 17, 'Account Approved', 'Hello Catherine, your officer account has been approved by admin. owonye', 'system', 1, NULL, NULL, '2026-01-29 12:24:43', NULL, NULL),
(426, 1, 'New Payment Recorded', 'Payment of UGX 100,000 received from customer \'Nakajja Molly\' for Loan ID: #29', 'system', 1, NULL, NULL, '2026-01-30 09:17:55', NULL, NULL),
(427, 21, 'New Payment Recorded', 'Payment of UGX 100,000 received from customer \'Nakajja Molly\' for Loan ID: #29', 'system', 0, NULL, NULL, '2026-01-30 09:17:55', NULL, NULL),
(428, 1, 'New Payment Recorded', 'Payment of UGX 100,000 received from customer \'Nakajja Molly\' for Loan ID: #29', 'system', 1, NULL, NULL, '2026-01-30 09:19:33', NULL, NULL),
(429, 21, 'New Payment Recorded', 'Payment of UGX 100,000 received from customer \'Nakajja Molly\' for Loan ID: #29', 'system', 0, NULL, NULL, '2026-01-30 09:19:33', NULL, NULL),
(430, 1, 'New Payment Recorded', 'Ronald Muwanji paid $400,000.00 via Cash (Ref 1003) on 2026-02-01', 'payment', 1, 1, 1, '2026-02-01 11:11:04', NULL, NULL),
(431, 21, 'New Payment Recorded', 'Ronald Muwanji paid $400,000.00 via Cash (Ref 1003) on 2026-02-01', 'payment', 0, 1, 1, '2026-02-01 11:11:04', NULL, NULL),
(432, 17, 'greetings', 'hi my love', 'system', 1, 1, 1, '2026-02-02 10:45:43', NULL, NULL),
(433, 1, 'New Payment Recorded', 'Payment of UGX 500,000 received from customer \'Sebbi Salama\' for Loan ID: #14', 'system', 1, NULL, NULL, '2026-02-07 16:18:09', NULL, NULL),
(434, 21, 'New Payment Recorded', 'Payment of UGX 500,000 received from customer \'Sebbi Salama\' for Loan ID: #14', 'system', 0, NULL, NULL, '2026-02-07 16:18:09', NULL, NULL),
(435, 1, '', 'Pay date passed for Tenant #1 and rent not fully paid', '', 1, 1, 1, '2026-02-07 16:55:02', NULL, NULL),
(436, 21, '', 'Pay date passed for Tenant #1 and rent not fully paid', '', 0, 1, 1, '2026-02-07 16:55:02', NULL, NULL),
(437, 1, '', 'Pay date passed for Tenant #1 and rent not fully paid', '', 1, 1, NULL, '2026-02-07 16:56:41', NULL, 0),
(438, 21, '', 'Pay date passed for Tenant #1 and rent not fully paid', '', 0, 1, NULL, '2026-02-07 16:56:41', NULL, 0),
(439, 1, '', 'Pay date passed for Tenant #1 and rent not fully paid', '', 1, 1, 1, '2026-02-07 17:13:20', NULL, NULL),
(440, 21, '', 'Pay date passed for Tenant #1 and rent not fully paid', '', 0, 1, 1, '2026-02-07 17:13:20', NULL, NULL),
(441, 1, 'New Payment Recorded', 'Payment of UGX 30,000 received from customer \'Nakajja Molly\' for Loan ID: #29', 'system', 1, NULL, NULL, '2026-02-08 09:05:29', NULL, NULL),
(442, 21, 'New Payment Recorded', 'Payment of UGX 30,000 received from customer \'Nakajja Molly\' for Loan ID: #29', 'system', 0, NULL, NULL, '2026-02-08 09:05:29', NULL, NULL),
(443, 1, 'New Payment Recorded', 'Payment of UGX 40,000 received from customer \'Mash Little\' for Loan ID: #25', 'system', 1, NULL, NULL, '2026-02-08 09:05:43', NULL, NULL),
(444, 21, 'New Payment Recorded', 'Payment of UGX 40,000 received from customer \'Mash Little\' for Loan ID: #25', 'system', 0, NULL, NULL, '2026-02-08 09:05:43', NULL, NULL),
(445, 1, '', 'Pay date passed for Tenant #1 and rent not fully paid', '', 1, 1, 1, '2026-02-08 09:43:43', NULL, NULL),
(446, 21, '', 'Pay date passed for Tenant #1 and rent not fully paid', '', 0, 1, 1, '2026-02-08 09:43:43', NULL, NULL),
(447, 1, '', 'Pay date passed for Tenant #1 and rent not fully paid', '', 1, 1, 1, '2026-02-08 09:43:51', NULL, NULL),
(448, 21, '', 'Pay date passed for Tenant #1 and rent not fully paid', '', 0, 1, 1, '2026-02-08 09:43:51', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notification_replies`
--

DROP TABLE IF EXISTS `notification_replies`;
CREATE TABLE IF NOT EXISTS `notification_replies` (
  `reply_id` int NOT NULL AUTO_INCREMENT,
  `notification_id` int NOT NULL,
  `from_user_id` int NOT NULL,
  `to_user_id` int DEFAULT NULL,
  `reply_message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`reply_id`),
  KEY `notification_id` (`notification_id`),
  KEY `from_user_id` (`from_user_id`),
  KEY `to_user_id` (`to_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_replies`
--

INSERT INTO `notification_replies` (`reply_id`, `notification_id`, `from_user_id`, `to_user_id`, `reply_message`, `created_at`) VALUES
(2, 59, 3, 1, 'wat', '2025-12-08 06:49:25');

-- --------------------------------------------------------

--
-- Table structure for table `officers`
--

DROP TABLE IF EXISTS `officers`;
CREATE TABLE IF NOT EXISTS `officers` (
  `officer_id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_visible` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Encrypted reversible password for admin viewing',
  `is_active` tinyint(1) DEFAULT '1',
  `can_change_password` tinyint(1) DEFAULT '0',
  `theme_preference` enum('light','dark') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'light',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`officer_id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `officers`
--

INSERT INTO `officers` (`officer_id`, `username`, `email`, `phone`, `password`, `password_visible`, `is_active`, `can_change_password`, `theme_preference`, `created_at`, `updated_at`) VALUES
(1, 'Ambrose', 'mayiko@gmail.com', '0772305000', '$2y$10$T42lZ0bxf76V9aeHfQ3OC.nPb6VhbFCQypjrZFNeKccafyiP2hTjK', NULL, 1, 0, 'light', '2025-11-29 10:10:21', '2026-01-23 10:17:02'),
(2, 'Muwanji Ronald', 'jb@gmail.com', '0780247195', '$2y$10$u2Uasx2KI9skQI.o7kykt.bmEAIRmdAQ3rYMMUXB7lh/MV/LT9T8y', 'y0xy+s81wnsPIMFHBeUteVUrVSJsMsRhMCpzcZ6Hriw=', 1, 0, 'light', '2025-11-30 15:40:57', '2026-01-22 10:48:29'),
(3, 'Mahad', 'mahad@gmail.com', '0780345123', '$2y$10$VsN4FRjXTKm3gDyn7YcKxeJyS4cvNhqFDzgNr2TpMhui601y8oKXK', NULL, 1, 0, 'light', '2025-12-02 07:28:34', '2026-01-23 10:17:02'),
(4, 'Kitatta Emma', 'emmanuelkitatta389@gmail.com', '0712345600', '$2y$10$c7QK86zy/Ywvz3coPsC6duGdIDmFWrj97q6An.Wgt4vy.n2POhMcy', '92pHxnSnrLfTr9Nkca28AfLaHEKBtobTRvPoj8/5DAQ=', 1, 0, 'light', '2025-12-08 07:47:12', '2026-01-03 15:04:53'),
(5, 'Joep', 'joep@gmail.com', '0789123456', '$2y$10$Vcde.d42lvqfCDYallWOpuNjFjB/bjzwDOyLX8VcfLcFmuPFvhPai', '1P6+EnazGOevvw03k5UMU+VQWjlXH6/xlsFkdbHtEgM=', 1, 0, 'light', '2026-01-07 13:39:45', '2026-01-07 13:40:33'),
(6, 'Catherine', 'catherine@gmail.com', '0788847145', '$2y$10$aZ84sfmCFrJEa56nu31fgeopuVKWZLwPq.izpAXThphuVW0OoGzfG', 'kNhkpQsohkIUeamNWwiUdflh9/MWOF6yUNnr2eIUxIM=', 1, 0, 'light', '2026-01-10 10:55:25', '2026-01-18 15:01:25'),
(7, 'Mugerwa Michyo', 'mugerwa@gmail.com', '0755247195', '$2y$10$c8xxIIDgVq/3cSiVjqpHWOr9ajtKlFGVKDb9LnDeRhf53EIDBglGO', 'DavM9KSPJmmfZ7qJTq7fvdcfz6GVUoVYb0C4QZzl/QU=', 1, 0, 'light', '2026-01-21 17:36:13', '2026-01-21 17:39:53'),
(8, 'Sekajja Emmanuel', 'emma@gmail.com', '0790123212', '$2y$10$Ym6ybwc8tDFDjbVCJFijD.6VhGL8fizb/.slkKP5OCPRgIU.P1GA2', 'Bha2YubqegiRrAZGWC78Gr4MMqbXPaF1EQQAZLPb51I=', 1, 0, 'light', '2026-01-22 19:03:06', '2026-01-22 19:03:52');

-- --------------------------------------------------------

--
-- Table structure for table `officer_applications`
--

DROP TABLE IF EXISTS `officer_applications`;
CREATE TABLE IF NOT EXISTS `officer_applications` (
  `application_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `full_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('male','female') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `national_id` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `primary_phone` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone_numbers` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `parents_alive` enum('yes','no') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'no',
  `parents_status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'both_alive',
  `father_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `father_national_id` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `father_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `father_contacts` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `mother_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mother_national_id` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mother_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `mother_contacts` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `next_of_kin_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `next_of_kin_relationship` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `next_of_kin_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `next_of_kin_phone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `languages` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`application_id`),
  KEY `fk_officer_application_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `officer_applications`
--

INSERT INTO `officer_applications` (`application_id`, `user_id`, `full_name`, `date_of_birth`, `gender`, `national_id`, `primary_phone`, `phone_numbers`, `address`, `parents_alive`, `parents_status`, `father_name`, `father_national_id`, `father_address`, `father_contacts`, `mother_name`, `mother_national_id`, `mother_address`, `mother_contacts`, `next_of_kin_name`, `next_of_kin_relationship`, `next_of_kin_address`, `next_of_kin_phone`, `languages`, `created_at`) VALUES
(1, 3, 'Muwanji', '2003-12-10', 'male', 'CM03123445RRA', '0780247195', '[\"1234567890\"]', 'Naluvule- Wakiso', 'yes', 'both_alive', 'Mahad', 'CM07123454ASC', 'Naluvule- Wakiso', '2341567890', 'Gift', 'CF07123454ASC', 'Naluvule- Wakiso', '9876543210', 'Mahad', 'Mother', 'Naluvule- Wakiso', '2341567890', 'English, Luganda', '2025-11-30 15:40:57'),
(2, 8, 'Kitatta Emmanuel', '2000-06-30', 'male', 'CM00156111ASC', '0712345600', '[\"None\"]', 'Kattwe', 'no', 'both_dead', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Musiige Alfred', 'Son', 'Kattwe', '0764779478', 'English, Luganda, Lupatwa', '2025-12-08 07:47:12'),
(3, 16, 'Joep', '2003-12-12', 'male', 'CM0312342EWQR', '0789123456', '[\"none\"]', 'Home', 'no', 'father_dead', NULL, NULL, NULL, NULL, 'Milly', 'CF0312342EWQR', 'home', '0768901234', 'Mahad', 'Son', 'home', '0786123456', 'Lusoga, luganda, english', '2026-01-07 13:39:45'),
(4, 17, 'Cathy', '2000-02-10', 'female', 'CF00123454BBB', '0788847145', '[\"none\"]', 'Nansana Masitoowa', 'yes', 'both_alive', 'Cathy', 'CM0012345QWA', 'Nansana Masitoowa', '0772305090', 'Musoke', 'CM0012345QER', 'Katwe', '0768234765', 'Musoke', 'Father', 'Katwe', '0780241111', 'English, Luganda', '2026-01-10 10:55:25'),
(5, 22, 'Mugerwa', '2002-06-21', 'male', 'CM0223324RETQ', '0755247195', '[\"None\"]', 'Naluvule', 'yes', 'both_alive', 'Muwanji Ronald Bawande', 'CM0223324REAS', 'Naluvule', '0745123412', 'Mukadde Molly', 'CF98223324REAS', 'Naluvule', '0745123410', 'Muwanji Ronald Bawande', 'Friend', 'Naluvule', '0780247155', 'Luganda, English', '2026-01-21 17:36:13'),
(6, 23, 'Sekajja Emmanuel', '2000-02-22', 'male', 'CM00123454BAB', '0790123212', '[\"none\"]', 'Kattwe', 'no', 'both_dead', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Muwanji', 'Father', 'Kattwe', '0760125122', 'English, Luganda', '2026-01-22 19:03:06');

-- --------------------------------------------------------

--
-- Table structure for table `officer_documents`
--

DROP TABLE IF EXISTS `officer_documents`;
CREATE TABLE IF NOT EXISTS `officer_documents` (
  `document_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `document_category` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_size` int DEFAULT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`document_id`),
  KEY `fk_officer_document_user` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `officer_documents`
--

INSERT INTO `officer_documents` (`document_id`, `user_id`, `document_category`, `file_name`, `file_path`, `file_type`, `file_size`, `description`, `created_at`) VALUES
(1, 3, 'national_id', 'Screenshot 2025-11-23 022742.png', 'uploads/officers/3/doc_692c65895e39a2.65506316.png', 'image/png', 73032, 'Officer National ID', '2025-11-30 15:40:57'),
(2, 3, 'father_national_id', 'Screenshot 2025-08-09 180544.png', 'uploads/officers/3/doc_692c65895ff809.61800798.png', 'image/png', 229173, 'Father National ID', '2025-11-30 15:40:57'),
(3, 3, 'mother_national_id', 'Screenshot 2025-08-13 124308.png', 'uploads/officers/3/doc_692c6589618fe3.78802893.png', 'image/png', 192225, 'Mother National ID', '2025-11-30 15:40:57'),
(4, 3, 'other', 'Screenshot 2025-08-13 133006.png', 'uploads/officers/3/doc_692c6589631342.48430020.png', 'image/png', 46181, 'toppie', '2025-11-30 15:40:57'),
(5, 3, 'education', 'Screenshot 2025-11-23 022742.png', 'uploads/officers/3/doc_692c658969bea9.10966491.png', 'image/png', 73032, 'Education proof for UCE', '2025-11-30 15:40:57'),
(6, 8, 'national_id', 'Screenshot 2025-08-09 180544.png', 'uploads/officers/8/doc_69368280f29463.26698941.png', 'image/png', 229173, 'Officer National ID', '2025-12-08 07:47:12'),
(7, 8, 'other', 'Screenshot 2025-08-13 133006.png', 'uploads/officers/8/doc_69368280f38164.54419328.png', 'image/png', 46181, 'my toppie', '2025-12-08 07:47:12'),
(8, 8, 'education', 'Screenshot 2025-11-26 000659.png', 'uploads/officers/8/doc_69368281036ab1.49816281.png', 'image/png', 139570, 'Education proof for UCE', '2025-12-08 07:47:13'),
(9, 8, 'education', 'Screenshot 2025-11-18 151151 - Copy.png', 'uploads/officers/8/doc_6936828104bcf7.14126033.png', 'image/png', 34834, 'Education proof for UACE', '2025-12-08 07:47:13'),
(10, 16, 'national_id', 'Screenshot (104).png', 'uploads/officers/16/doc_695e6221df6474.69534050.png', 'image/png', 891471, 'Officer National ID', '2026-01-07 13:39:45'),
(11, 16, 'education', 'Screenshot (99).png', 'uploads/officers/16/doc_695e6221e89ef6.13602575.png', 'image/png', 415019, 'Education proof for UCE', '2026-01-07 13:39:45'),
(12, 17, 'national_id', 'Picture1.png', 'uploads/officers/17/doc_6962301dafb735.66024419.png', 'image/png', 39675, 'Officer National ID', '2026-01-10 10:55:25'),
(13, 17, 'mother_national_id', 'JS Badge-1.png', 'uploads/officers/17/doc_6962301db27965.15646462.png', 'image/png', 64246, 'Mother National ID', '2026-01-10 10:55:25'),
(14, 17, 'education', 'JS Badge-2.png', 'uploads/officers/17/doc_6962301db54d56.50030037.png', 'image/png', 92208, 'Education proof for UCE', '2026-01-10 10:55:25'),
(15, 22, 'national_id', 'Screenshot 2025-12-15 094847.png', 'uploads/officers/22/doc_69710e8d2d4d90.46051926.png', 'image/png', 312556, 'Officer National ID', '2026-01-21 17:36:13'),
(16, 22, 'father_national_id', 'Screenshot 2026-01-04 124437.png', 'uploads/officers/22/doc_69710e8d2df769.55194358.png', 'image/png', 263259, 'Father National ID', '2026-01-21 17:36:13'),
(17, 22, 'mother_national_id', 'Screenshot 2025-12-15 104349.png', 'uploads/officers/22/doc_69710e8d2e7227.88478296.png', 'image/png', 192583, 'Mother National ID', '2026-01-21 17:36:13'),
(18, 22, 'other', 'Screenshot 2025-12-15 104340.png', 'uploads/officers/22/doc_69710e8d2f13c4.62177680.png', 'image/png', 1066101, 'thats just that', '2026-01-21 17:36:13'),
(19, 22, 'education', 'Screenshot 2025-12-19 214342.png', 'uploads/officers/22/doc_69710e8d352a77.90642314.png', 'image/png', 85738, 'Education proof for UCE', '2026-01-21 17:36:13'),
(20, 23, 'national_id', 'loan_payment_schedule_17.pdf', 'uploads/officers/23/doc_6972746aca4751.54535009.pdf', 'application/pdf', 2438, 'Officer National ID', '2026-01-22 19:03:06');

-- --------------------------------------------------------

--
-- Table structure for table `officer_education`
--

DROP TABLE IF EXISTS `officer_education`;
CREATE TABLE IF NOT EXISTS `officer_education` (
  `education_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `education_level` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `institution` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `year_completed` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `document_id` int DEFAULT NULL,
  `document_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`education_id`),
  KEY `fk_officer_education_user` (`user_id`),
  KEY `fk_officer_education_document` (`document_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `officer_education`
--

INSERT INTO `officer_education` (`education_id`, `user_id`, `education_level`, `institution`, `year_completed`, `document_id`, `document_path`, `created_at`) VALUES
(1, 3, 'UCE', 'Mengo SS', '2020', 5, 'uploads/officers/3/doc_692c658969bea9.10966491.png', '2025-11-30 15:40:57'),
(2, 8, 'UCE', 'Mengo SS', '2020', 8, 'uploads/officers/8/doc_69368281036ab1.49816281.png', '2025-12-08 07:47:13'),
(3, 8, 'UACE', 'Mengo SS', '2022', 9, 'uploads/officers/8/doc_6936828104bcf7.14126033.png', '2025-12-08 07:47:13'),
(4, 8, 'Bachelor', 'Ndejje University', '2025', NULL, NULL, '2025-12-08 07:47:13'),
(5, 16, 'UCE', 'Bodo', '2020', 11, 'uploads/officers/16/doc_695e6221e89ef6.13602575.png', '2026-01-07 13:39:45'),
(6, 17, 'UCE', 'Mengo SS', '2016', 14, 'uploads/officers/17/doc_6962301db54d56.50030037.png', '2026-01-10 10:55:25'),
(7, 22, 'UCE', 'KCS', '2012', 19, 'uploads/officers/22/doc_69710e8d352a77.90642314.png', '2026-01-21 17:36:13'),
(8, 23, 'UCE', 'Mengo SS', '2020', NULL, NULL, '2026-01-22 19:03:06');

-- --------------------------------------------------------

--
-- Table structure for table `officer_loan_access`
--

DROP TABLE IF EXISTS `officer_loan_access`;
CREATE TABLE IF NOT EXISTS `officer_loan_access` (
  `id` int NOT NULL AUTO_INCREMENT,
  `officer_id` int NOT NULL,
  `loan_id` int NOT NULL,
  `granted_by` int DEFAULT NULL,
  `granted_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `officer_loan_unique` (`officer_id`,`loan_id`),
  KEY `fk_access_loan` (`loan_id`),
  KEY `fk_access_admin` (`granted_by`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `officer_loan_access`
--

INSERT INTO `officer_loan_access` (`id`, `officer_id`, `loan_id`, `granted_by`, `granted_at`) VALUES
(7, 3, 17, 1, '2026-01-20 12:05:32'),
(10, 3, 23, 1, '2026-01-22 10:04:23'),
(11, 3, 25, 1, '2026-01-22 10:06:32'),
(12, 23, 23, 1, '2026-01-22 22:48:32'),
(14, 17, 28, 1, '2026-01-25 12:46:23');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE IF NOT EXISTS `password_resets` (
  `reset_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `token` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`reset_id`),
  UNIQUE KEY `token` (`token`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_codes`
--

DROP TABLE IF EXISTS `password_reset_codes`;
CREATE TABLE IF NOT EXISTS `password_reset_codes` (
  `user_id` int NOT NULL,
  `reset_code` varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  KEY `created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_requests`
--

DROP TABLE IF EXISTS `password_reset_requests`;
CREATE TABLE IF NOT EXISTS `password_reset_requests` (
  `request_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` int DEFAULT NULL,
  `status` enum('pending','approved','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `rejection_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`request_id`),
  KEY `user_id` (`user_id`),
  KEY `approved_by` (`approved_by`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
CREATE TABLE IF NOT EXISTS `payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tenant_id` int NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `method` enum('Cash','M-Pesa','Bank Transfer','Cheque') DEFAULT 'Cash',
  `processed_by` int DEFAULT NULL,
  `receipt_no` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `receipt_no` (`receipt_no`),
  KEY `tenant_id` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `properties`
--

DROP TABLE IF EXISTS `properties`;
CREATE TABLE IF NOT EXISTS `properties` (
  `property_id` int NOT NULL AUTO_INCREMENT,
  `property_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `officer_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`property_id`),
  KEY `fk_property_officer` (`officer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `properties`
--

INSERT INTO `properties` (`property_id`, `property_name`, `address`, `officer_id`, `created_at`, `updated_at`) VALUES
(1, 'Test Prop', 'Address', 4, '2026-02-01 11:55:47', '2026-02-01 11:55:47');

-- --------------------------------------------------------

--
-- Table structure for table `property_tenants`
--

DROP TABLE IF EXISTS `property_tenants`;
CREATE TABLE IF NOT EXISTS `property_tenants` (
  `tenant_id` int NOT NULL AUTO_INCREMENT,
  `property_id` int NOT NULL,
  `room_number` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tenant_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount_due` decimal(12,2) NOT NULL,
  `amount_paid` decimal(12,2) NOT NULL DEFAULT '0.00',
  `arrears` decimal(12,2) NOT NULL DEFAULT '0.00',
  `month` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('empty','cleared','pending','arrears') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'empty',
  `date_of_follow_up` date DEFAULT NULL,
  `last_payment_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`tenant_id`),
  KEY `fk_tenant_property` (`property_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `savings_accounts`
--

DROP TABLE IF EXISTS `savings_accounts`;
CREATE TABLE IF NOT EXISTS `savings_accounts` (
  `savings_id` int NOT NULL AUTO_INCREMENT,
  `savings_customer_id` int NOT NULL,
  `initial_deposit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `duration_months` int DEFAULT NULL,
  `status` enum('active','matured','closed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`savings_id`),
  KEY `idx_customer_id` (`savings_customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `savings_customers`
--

DROP TABLE IF EXISTS `savings_customers`;
CREATE TABLE IF NOT EXISTS `savings_customers` (
  `savings_customer_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `customer_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `national_id` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('male','female') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `occupation` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employer` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `monthly_income` decimal(12,2) DEFAULT NULL,
  `next_of_kin_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `next_of_kin_phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `next_of_kin_relationship` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `next_of_kin_address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) DEFAULT '1' COMMENT 'Account status',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`savings_customer_id`),
  UNIQUE KEY `national_id` (`national_id`),
  KEY `user_id` (`user_id`),
  KEY `phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `savings_transactions`
--

DROP TABLE IF EXISTS `savings_transactions`;
CREATE TABLE IF NOT EXISTS `savings_transactions` (
  `transaction_id` int NOT NULL AUTO_INCREMENT,
  `savings_id` int NOT NULL,
  `transaction_type` enum('deposit','withdrawal') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `transaction_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `performed_by` int DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`transaction_id`),
  KEY `idx_savings_id` (`savings_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tenants`
--

DROP TABLE IF EXISTS `tenants`;
CREATE TABLE IF NOT EXISTS `tenants` (
  `id` int NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `next_of_kin_name` varchar(100) DEFAULT NULL,
  `next_of_kin_phone` varchar(20) DEFAULT NULL,
  `arrears_balance` decimal(10,2) DEFAULT '0.00',
  `initial_follow_up_day` int DEFAULT '1',
  `status` enum('Active','Evicted','Moved Out','Left') DEFAULT 'Active',
  `dof` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tenants`
--

INSERT INTO `tenants` (`id`, `full_name`, `email`, `phone`, `next_of_kin_name`, `next_of_kin_phone`, `arrears_balance`, `initial_follow_up_day`, `status`, `dof`) VALUES
(1, 'Test Tenant', NULL, '555-0100', NULL, NULL, 50000.00, 5, 'Active', '2026-02-05');

-- --------------------------------------------------------

--
-- Table structure for table `units`
--

DROP TABLE IF EXISTS `units`;
CREATE TABLE IF NOT EXISTS `units` (
  `id` int NOT NULL AUTO_INCREMENT,
  `property_id` int NOT NULL,
  `unit_number` varchar(20) NOT NULL,
  `unit_type` varchar(50) DEFAULT NULL,
  `status` enum('Occupied','Vacant','Maintenance') DEFAULT 'Vacant',
  `monthly_rent` decimal(10,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `property_id` (`property_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `units`
--

INSERT INTO `units` (`id`, `property_id`, `unit_number`, `unit_type`, `status`, `monthly_rent`) VALUES
(1, 1, '101', NULL, 'Occupied', 500000.00);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_visible` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Encrypted reversible password for admin viewing',
  `profile_picture` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_type` enum('admin','officer','customer') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'customer',
  `is_active` tinyint(1) DEFAULT '1',
  `can_change_password` tinyint(1) DEFAULT '0',
  `theme_preference` enum('light','dark') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'light',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`),
  KEY `user_type` (`user_type`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `email`, `phone`, `password`, `password_visible`, `profile_picture`, `user_type`, `is_active`, `can_change_password`, `theme_preference`, `created_at`, `updated_at`) VALUES
(1, 'Ambrose', 'mayiko@gmail.com', '0772305000', '$2y$10$T42lZ0bxf76V9aeHfQ3OC.nPb6VhbFCQypjrZFNeKccafyiP2hTjK', NULL, NULL, 'admin', 1, 0, 'light', '2025-11-29 10:10:21', '2026-02-01 15:49:57'),
(2, 'Muwanji Ronald Bawande', 'muwanji@gmail.com', '0780247196', '$2y$10$eGjRP5PKf2HjMOaVbaUpgudsJ6dEEEw1MYdvd3E/K4ZK8tGPCWONi', NULL, NULL, 'customer', 1, 0, 'light', '2025-11-30 14:28:36', '2026-01-31 17:06:00'),
(3, 'Muwanji Ronald', 'jb@gmail.com', '0780247195', '$2y$10$u2Uasx2KI9skQI.o7kykt.bmEAIRmdAQ3rYMMUXB7lh/MV/LT9T8y', 'y0xy+s81wnsPIMFHBeUteVUrVSJsMsRhMCpzcZ6Hriw=', 'uploads/officers/3/profile.png', 'officer', 1, 0, 'dark', '2025-11-30 15:40:57', '2026-01-31 17:58:20'),
(4, 'Marion', 'marion@gmail.com', '0780345678', '$2y$10$n6DOfl0OE2MBGlz7AtM3aeQxtpYB60hCYpN/WmvCWxgC0GdZP4Ub6', NULL, NULL, 'customer', 1, 0, 'light', '2025-12-01 14:51:30', '2026-01-23 10:17:02'),
(5, 'Mahad', 'mahad@gmail.com', '0780345123', '$2y$10$VsN4FRjXTKm3gDyn7YcKxeJyS4cvNhqFDzgNr2TpMhui601y8oKXK', NULL, NULL, 'officer', 1, 0, 'light', '2025-12-02 07:28:34', '2026-01-23 10:17:02'),
(6, 'Aunt Aisha', 'aisha@gmail.com', '0712345678', '$2y$10$8H1z4jLvbSPGdnejFFoYL.Fs/jnH3GklbCtmKEz7xqRBH/1jcSBua', NULL, NULL, 'customer', 1, 0, 'light', '2025-12-02 14:06:29', '2025-12-02 14:06:29'),
(7, 'Aunt Aisha', 'cathy@gmail.com', '0712345999', '$2y$10$njxHBL7kGPnehWOQwUu/D.6/7z3L8I9G9HsSTdLrUydeKRrLG4YRy', NULL, NULL, 'customer', 1, 0, 'light', '2025-12-03 06:54:52', '2025-12-03 06:54:52'),
(8, 'Kitatta Emma', 'emmanuelkitatta389@gmail.com', '0712345600', '$2y$10$c7QK86zy/Ywvz3coPsC6duGdIDmFWrj97q6An.Wgt4vy.n2POhMcy', '92pHxnSnrLfTr9Nkca28AfLaHEKBtobTRvPoj8/5DAQ=', NULL, 'officer', 1, 0, 'light', '2025-12-08 07:47:12', '2026-01-03 15:04:53'),
(9, 'Nakalembe Martha Linda', 'linda@gmail.com', '0764779467', '$2y$10$cVMkDOkCEko.j32LppIb7O4LFHv8rihWhyWJ5xRB01ra.zO7YVqeW', NULL, NULL, 'customer', 1, 0, 'light', '2025-12-08 08:52:31', '2025-12-08 08:52:31'),
(10, 'kintu Alex', 'alex@gmail.com', '0780247888', '$2y$10$gxdfpHDQz.bKilFNoortMuyUeF4RxMUx0/VtqKv1gNa14YgM01CX6', NULL, NULL, 'customer', 1, 0, 'light', '2025-12-08 09:44:24', '2025-12-08 09:44:24'),
(11, 'Nakimbugwe Josephine', 'josephine@gmail.com', '0764771111', '$2y$10$ijPnTp9G2V4rxbkDIbe5huiJfM4RaDslllIPuTVRlr2PSkM9.vlA6', NULL, NULL, 'customer', 1, 0, 'light', '2025-12-08 09:48:17', '2025-12-08 09:48:17'),
(12, 'Sebbi Salama', 'sebbi@gmail.com', '076477345', '$2y$10$.JP2jH6YdtMrOJkl5lP4ZeFOtG83Bj3ehuu6indaV9Ro/0ze5PtkS', NULL, NULL, 'customer', 1, 0, 'light', '2025-12-08 09:52:46', '2025-12-08 09:52:46'),
(13, 'Muwanji Ronald Bawande', 'ronaldscofil@gmail.com', '0780247190', '$2y$10$QKsr3n9V/ZRVgORh4ZKxYek2kwbr6eIGSxXoz43QH75YHFGdtjLIa', NULL, NULL, 'customer', 1, 0, 'light', '2025-12-20 12:40:26', '2025-12-20 12:40:26'),
(14, 'Mulindwa Joseph', 'scofild@gmail.com', '0780247133', '$2y$10$ZNqcqejBvIxRXNNVhui7MuulH6TWok6AXP3puIaTeXEg8ZCpXoPaW', NULL, NULL, 'customer', 1, 0, 'light', '2025-12-20 13:16:47', '2025-12-20 13:16:47'),
(15, 'Musoke', 'bobm@gmail.com', '0780241111', '$2y$10$rOryPGHbEwUQKwywLwLgy.uUkNNnwDc74YNZwO7hurVXcq6ii5Gni', NULL, NULL, 'customer', 1, 0, 'light', '2026-01-04 12:55:06', '2026-01-04 12:55:06'),
(16, 'Joep', 'joep@gmail.com', '0789123456', '$2y$10$Vcde.d42lvqfCDYallWOpuNjFjB/bjzwDOyLX8VcfLcFmuPFvhPai', '1P6+EnazGOevvw03k5UMU+VQWjlXH6/xlsFkdbHtEgM=', NULL, 'officer', 1, 0, 'light', '2026-01-07 13:39:45', '2026-01-07 13:40:33'),
(17, 'Catherine', 'catherine@gmail.com', '0788847145', '$2y$10$aZ84sfmCFrJEa56nu31fgeopuVKWZLwPq.izpAXThphuVW0OoGzfG', 'kNhkpQsohkIUeamNWwiUdflh9/MWOF6yUNnr2eIUxIM=', NULL, 'officer', 1, 0, 'light', '2026-01-10 10:55:25', '2026-01-29 12:24:43'),
(18, 'Mash', 'mash@gmail.com', '0760241111', '$2y$10$DVYCG6/VG5OAMGooNrqTKeI50xYF/wrUhqtn5uLBBYeYCNyqXIGAK', NULL, NULL, 'customer', 1, 0, 'light', '2026-01-12 13:50:23', '2026-01-12 13:50:23'),
(19, 'Mash', 'mashie@gmail.com', '0760441111', '$2y$10$c5JrUO6DMJFxXf7HLybWcOu6e66aYIRao.iFQapficNXCpWc/8K.K', NULL, NULL, 'customer', 1, 0, 'light', '2026-01-13 12:38:50', '2026-01-13 12:38:50'),
(20, 'Shaban', 'shaban@gmail.com', '0730241111', '$2y$10$zPj51e..U6SkNnKy9EOJW.PKuIJzWXvVKrBZSYddGynif0mtgdwKW', NULL, NULL, 'customer', 1, 0, 'light', '2026-01-13 13:35:29', '2026-01-13 13:35:29'),
(21, 'Muwanji Ronald', 'ronaldo@gmail.com', '0709247195', '$2y$10$Y7y/mMETgJd5eaa93DM/sujEUwe1CFTb1xRaS.yypE8SVOrC7AyYS', NULL, NULL, 'admin', 1, 0, 'light', '2026-01-21 17:30:27', '2026-01-21 17:30:27'),
(22, 'Mugerwa Michyo', 'mugerwa@gmail.com', '0755247195', '$2y$10$c8xxIIDgVq/3cSiVjqpHWOr9ajtKlFGVKDb9LnDeRhf53EIDBglGO', 'DavM9KSPJmmfZ7qJTq7fvdcfz6GVUoVYb0C4QZzl/QU=', NULL, 'officer', 1, 0, 'light', '2026-01-21 17:36:13', '2026-01-21 17:39:53'),
(23, 'Sekajja Emmanuel', 'emma@gmail.com', '0790123212', '$2y$10$Ym6ybwc8tDFDjbVCJFijD.6VhGL8fizb/.slkKP5OCPRgIU.P1GA2', 'Bha2YubqegiRrAZGWC78Gr4MMqbXPaF1EQQAZLPb51I=', NULL, 'officer', 1, 0, 'light', '2026-01-22 19:03:06', '2026-01-28 11:50:34'),
(24, 'Dwalo Bernard', 'dwalo@gmail.com', '0760125321', '$2y$10$NkjX3GDACFODBzHARUnBF.8kpm55.LOmFyf3ekL4XnMO7VUpjuAYa', NULL, NULL, 'customer', 1, 0, 'light', '2026-01-22 19:14:58', '2026-01-22 19:14:58'),
(25, 'Nagawa', 'nagawa1@gmail.com', '0760247079', '$2y$10$715bpkIb2oHOdfjjxlhkz.uJw7IhS1eB9l5rAurHE9mZCQ.RqvevW', NULL, NULL, 'customer', 1, 0, 'light', '2026-01-24 19:11:04', '2026-01-24 19:11:04'),
(26, 'Nakajja Molly', 'nakajja@gmail.com', '0760247011', '$2y$10$3TNJQ1ycpTTavH3hHn4BLuQYtOYoatcR5G/KGVFpa5GsnNBjbp09i', NULL, NULL, 'customer', 1, 0, 'light', '2026-01-25 13:08:22', '2026-01-25 13:08:22');

--
-- Constraints for dumped tables
--

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `fk_customer_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `customer_documents`
--
ALTER TABLE `customer_documents`
  ADD CONSTRAINT `fk_document_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_document_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `leases`
--
ALTER TABLE `leases`
  ADD CONSTRAINT `leases_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leases_ibfk_2` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `loans`
--
ALTER TABLE `loans`
  ADD CONSTRAINT `fk_loan_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_loan_officer` FOREIGN KEY (`officer_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `loan_officer_access`
--
ALTER TABLE `loan_officer_access`
  ADD CONSTRAINT `fk_loa_granted_by` FOREIGN KEY (`granted_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_loa_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_loa_officer` FOREIGN KEY (`officer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `loan_payments`
--
ALTER TABLE `loan_payments`
  ADD CONSTRAINT `fk_payment_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_payment_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `loan_schedule`
--
ALTER TABLE `loan_schedule`
  ADD CONSTRAINT `fk_schedule_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notification_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_notification_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `notification_replies`
--
ALTER TABLE `notification_replies`
  ADD CONSTRAINT `notification_replies_ibfk_1` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`notification_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notification_replies_ibfk_2` FOREIGN KEY (`from_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notification_replies_ibfk_3` FOREIGN KEY (`to_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `officer_applications`
--
ALTER TABLE `officer_applications`
  ADD CONSTRAINT `fk_officer_application_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `officer_documents`
--
ALTER TABLE `officer_documents`
  ADD CONSTRAINT `fk_officer_document_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `officer_education`
--
ALTER TABLE `officer_education`
  ADD CONSTRAINT `fk_officer_education_document` FOREIGN KEY (`document_id`) REFERENCES `officer_documents` (`document_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_officer_education_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `officer_loan_access`
--
ALTER TABLE `officer_loan_access`
  ADD CONSTRAINT `fk_access_admin` FOREIGN KEY (`granted_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_access_loan` FOREIGN KEY (`loan_id`) REFERENCES `loans` (`loan_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_access_officer` FOREIGN KEY (`officer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `password_reset_codes`
--
ALTER TABLE `password_reset_codes`
  ADD CONSTRAINT `fk_reset_code_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reset_code_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `password_reset_requests`
--
ALTER TABLE `password_reset_requests`
  ADD CONSTRAINT `fk_reset_request_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reset_request_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `properties`
--
ALTER TABLE `properties`
  ADD CONSTRAINT `fk_property_officer` FOREIGN KEY (`officer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `property_tenants`
--
ALTER TABLE `property_tenants`
  ADD CONSTRAINT `fk_tenant_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`property_id`) ON DELETE CASCADE;

--
-- Constraints for table `savings_accounts`
--
ALTER TABLE `savings_accounts`
  ADD CONSTRAINT `fk_savings_customer` FOREIGN KEY (`savings_customer_id`) REFERENCES `savings_customers` (`savings_customer_id`) ON DELETE CASCADE;

--
-- Constraints for table `savings_customers`
--
ALTER TABLE `savings_customers`
  ADD CONSTRAINT `fk_savings_customer_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `savings_transactions`
--
ALTER TABLE `savings_transactions`
  ADD CONSTRAINT `fk_savings_tx_savings` FOREIGN KEY (`savings_id`) REFERENCES `savings_accounts` (`savings_id`) ON DELETE CASCADE;

--
-- Constraints for table `units`
--
ALTER TABLE `units`
  ADD CONSTRAINT `units_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`property_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
