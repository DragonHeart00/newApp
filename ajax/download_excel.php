<?php
require_once('../config.php');

// Check admin access
if(!is_admin()){
    http_response_code(403);
    echo 'Du har ikke adgang til denne side';
    exit;
}

try {
    $file_id = $_GET['id'] ?? null;
    
    if (!$file_id) {
        http_response_code(400);
        echo 'Ingen fil ID angivet';
        exit;
    }
    
    // Get file info from database
    $file = $db->where('id', $file_id)->getOne('excel_files');
    
    if (!$file) {
        http_response_code(404);
        echo 'Fil ikke fundet';
        exit;
    }
    
    // Check if file data exists
    if (empty($file['file_data'])) {
        http_response_code(404);
        echo 'Fil data ikke fundet';
        exit;
    }
    
    // Determine content type based on file extension
    $extension = pathinfo($file['filename'], PATHINFO_EXTENSION);
    if ($extension === 'xlsx') {
        $content_type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    } elseif ($extension === 'csv') {
        $content_type = 'text/csv';
    } else {
        $content_type = 'application/octet-stream';
    }
    
    // Set headers for file download
    header('Content-Type: ' . $content_type);
    header('Content-Disposition: attachment; filename="' . $file['filename'] . '"');
    header('Content-Length: ' . strlen($file['file_data']));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    
    // Output file content from database
    echo $file['file_data'];
    exit;
    
} catch (Exception $e) {
    error_log("Error in download_excel.php: " . $e->getMessage());
    http_response_code(500);
    echo 'Der skete en fejl ved download';
    exit;
}
?>
