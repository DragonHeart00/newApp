<?php 
// Start output buffering to prevent JSON corruption
ob_start();

// Disable error display
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once('../config.php');

// Clean output buffer
ob_clean();

// Set JSON header
header('Content-Type: application/json');

// Check admin access
if(!is_admin()){
    sendJsonResponse([
        'status' => 'error',
        'message' => 'Du har ikke adgang til denne side'
    ]);
}

function sendJsonResponse($data) {
    ob_clean();
    echo json_encode($data);
    ob_end_flush();
    exit;
}

try {
    // Read the raw input
    $input = file_get_contents('php://input');

    // Decode the JSON input
    $postdata = json_decode($input, true);
    
    if (!$postdata) {
        sendJsonResponse([
            'status' => 'error',
            'message' => 'Invalid JSON data'
        ]);
    }

    $homework_id = $postdata['homework_id'];
    
    if (!$homework_id) {
        sendJsonResponse([
            'status' => 'error',
            'message' => 'Homework ID is required'
        ]);
    }

    $updated = 0; // 0 = not updated, 1 = updated, 2 = error
    $content_order = 0;
    
    foreach ($postdata['data'] as $columndata) {
        $audiofile = $columndata['c1'];
        $text = $columndata['c2'];

        $data = array(
            "homework_id"      => $homework_id,
            "content_order"    => $content_order,
            "audio_file"       => $audiofile,
            "text"             => $text,
            "multiple"         => 1,
            "type"             => 0 // Default value       
        );

        $id = $db->insert('homework_content', $data);
        if ($id) {
            if($updated !== 2) {
                $updated = 1;
            }
        } else {
            $updated = 2;
            error_log("Insert failed: " . $db->getLastError());
        }
        $content_order++;
    }

    if($updated == 1) {
        sendJsonResponse([
            'status' => 'success', 
            'message' => 'Data oprettet'
        ]);
    } else {
        $errormsg = $db->getLastError();
        sendJsonResponse([
            'status' => 'error', 
            'message' => $errormsg ?: 'Unknown database error'
        ]);
    }
    
} catch (Exception $e) {
    sendJsonResponse([
        'status' => 'error',
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}



?>