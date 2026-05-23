<?php
require_once('../config.php');

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Session er udløbet. Venligst log ind igen.'
    ]);
    exit;
}

// Get file ID from request
$fileId = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$fileId) {
    echo json_encode([
        'status' => 'error',
        'message' => 'File ID is required'
    ]);
    exit;
}

try {
    // Get file from database
    $db->where('id', $fileId);
    $file = $db->getOne('excel_files');
    
    if (!$file) {
        echo json_encode([
            'status' => 'error',
            'message' => 'File not found'
        ]);
        exit;
    }
    
    // Set headers for file download
    header('Content-Type: ' . $file['file_type']);
    header('Content-Disposition: attachment; filename="' . $file['filename'] . '"');
    header('Content-Length: ' . strlen($file['file_data']));
    header('Cache-Control: private, must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    
    // Output file content
    echo $file['file_data'];
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
