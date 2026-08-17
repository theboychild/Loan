<?php
// Secure file download handler for uploads directory
// Usage: download.php?file=filename.pdf

session_start();

// Only allow logged-in users (admin/officer)
require_once '../config.php';
require_once '../functions.php';
requireAdminOrOfficer();

$uploads_dir = realpath(__DIR__ . '/../uploads');
$file = isset($_GET['file']) ? basename($_GET['file']) : '';
$full_path = $uploads_dir . DIRECTORY_SEPARATOR . $file;

if (!$file || !file_exists($full_path) || strpos(realpath($full_path), $uploads_dir) !== 0) {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

// Set headers for download
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($full_path) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($full_path));
readfile($full_path);
exit;
