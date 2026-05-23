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

try {
    // Get Excel files for this organisation only
    $organisation_id = $_SESSION['organisation'];
    
    $db->where('organisation_id', $organisation_id);
    $db->orderBy('created_at', 'DESC');
    $files = $db->get('excel_files', null, 'id, filename, description, created_at, uploaded_by, organisation_id');
    
    if ($files) {
        echo json_encode([
            'status' => 'success',
            'files' => $files,
            'organisation_id' => $organisation_id
        ]);
    } else {
        echo json_encode([
            'status' => 'success',
            'files' => [],
            'organisation_id' => $organisation_id
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
