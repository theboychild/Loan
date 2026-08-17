<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_type = $_SESSION['user_type'] ?? 'customer';

if ($user_type === 'admin') {
    header('Location: admin/profile.php');
    exit();
} elseif ($user_type === 'officer') {
    header('Location: officer/profile.php');
    exit();
} else {
    // Customer profile - redirect to dashboard for now
    header('Location: dashboard.php');
    exit();
}
?>
