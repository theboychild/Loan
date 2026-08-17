<?php
session_start();
require_once 'config.php';
require_once 'functions.php';
requireLogin();

$document_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$customer_id = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;
$doc_id = isset($_GET['doc_id']) ? (int)$_GET['doc_id'] : 0;
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$path = isset($_GET['path']) ? $_GET['path'] : '';
$download = isset($_GET['download']) && $_GET['download'] == '1';

$document = null;
$file_path = null;
$file_name = null;
$file_type = null;

try {
    // Handle customer documents (legacy)
    if ($document_id > 0 && $customer_id > 0) {
        $stmt = $pdo->prepare("
            SELECT cd.*, c.customer_id
            FROM customer_documents cd
            JOIN customers c ON cd.customer_id = c.customer_id
            WHERE cd.document_id = ? AND cd.customer_id = ?
        ");
        $stmt->execute([$document_id, $customer_id]);
        $document = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($document) {
            $file_path = resolveStoredFilePath($document['file_path']);
            $file_name = $document['document_name'] ?: basename($file_path);
            $file_type = $document['file_type'] ?? null;
        }
    }
    // Handle officer documents
    elseif ($doc_id > 0 && $user_id > 0) {
        // Ensure table exists
        if (function_exists('ensureOfficerDocumentsTable')) {
            ensureOfficerDocumentsTable();
        }
        $stmt = $pdo->prepare("
            SELECT * FROM officer_documents
            WHERE document_id = ? AND user_id = ?
        ");
        $stmt->execute([$doc_id, $user_id]);
        $document = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($document) {
            $file_path = resolveStoredFilePath($document['file_path']);
            $file_name = $document['file_name'] ?: basename($file_path);
            $file_type = $document['file_type'] ?? null;
        }
    }
    // Handle direct path (for education documents)
    elseif (!empty($path)) {
        $file_path = resolveStoredFilePath($path);
        if ($file_path && file_exists($file_path)) {
            $file_name = basename($file_path);
            $file_type = mime_content_type($file_path);
        }
    }
    
    if (!$file_path || !file_exists($file_path)) {
        http_response_code(404);
        die('File not found on server.');
    }
    
    if (!$file_type) {
        $file_type = mime_content_type($file_path);
    }
    
    if ($download) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($file_name) . '"');
    } else {
        header('Content-Type: ' . $file_type);
        header('Content-Disposition: inline; filename="' . basename($file_name) . '"');
    }
    
    header('Content-Length: ' . filesize($file_path));
    header('Cache-Control: private, max-age=3600');
    
    readfile($file_path);
    exit();
} catch (PDOException $e) {
    http_response_code(500);
    die('Error accessing file: ' . $e->getMessage());
}

