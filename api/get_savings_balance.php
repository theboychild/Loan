<?php
// API removed: savings functionality has been removed from this codebase.
http_response_code(410);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['success' => false, 'message' => 'Removed']);
exit;
