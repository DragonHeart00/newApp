<?php
// Test database query
require_once('../config.php');

header('Content-Type: application/json');

$fileId = isset($_GET['id']) ? (int)$_GET['id'] : 24;

try {
    $db->where('id', $fileId);
    $file = $db->getOne('excel_files');
    
    if ($file) {
        echo json_encode([
            'status' => 'success',
            'message' => 'File found in database',
            'file_id' => $file['id'],
            'filename' => $file['filename'],
            'file_size' => strlen($file['file_data']),
            'file_type' => $file['file_type']
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'File not found',
            'file_id' => $fileId
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Exception: ' . $e->getMessage()
    ]);
}
?>
